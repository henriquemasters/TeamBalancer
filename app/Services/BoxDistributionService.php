<?php

namespace App\Services;

use App\Data\DistributionExecutionResult;
use App\Enums\DistributionRunStatus;
use App\Jobs\GenerateDistributionJustification;
use App\Models\DistributionAssignment;
use App\Models\DistributionRun;
use App\Models\DistributionSetting;
use App\Models\Employee;
use App\Models\EmployeeIncompatibility;
use App\Services\Distribution\Data\DistributionProblem;
use App\Services\Distribution\Data\DistributionSolverAssignment;
use App\Services\Distribution\Data\DistributionSolverEmployee;
use App\Services\Distribution\Data\DistributionSolverResult;
use App\Services\Distribution\Data\DistributionSolverSettings;
use App\Services\Distribution\Data\DistributionSolverStatus;
use App\Services\Distribution\GlpkDistributionSolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service responsável por executar a distribuição automática de colaboradores em boxes.
 *
 * O fluxo contempla leitura de configuração, validações prévias, múltiplas tentativas,
 * escolha da melhor distribuição pelo menor score e persistência transacional do histórico.
 */
class BoxDistributionService
{
    /**
     * @var array{
     *     distribution_mode: string,
     *     solver_driver: string,
     *     solver_status: string|null,
     *     solver_used_fallback: bool,
     *     candidate_groups_tested: int,
     *     execution_started_at: float,
     *     execution_duration_ms: int|null,
     *     solver_duration_ms: int,
     *     stopped_by_time_budget: bool,
     *     automatic_solver_skipped: bool,
     *     automatic_glpk_short_circuited: bool,
     *     solver_diagnostics: list<array<string, mixed>>
     * }
     */
    protected array $telemetry = [];

    /**
     * Executa a distribuição completa e retorna um resultado amigável para a interface.
     *
     * @param  list<int>|null  $employeeIds
     */
    public function execute(?array $employeeIds = null, string $distributionMode = 'manual'): DistributionExecutionResult
    {
        $this->startTelemetry($distributionMode);

        $settings = $this->loadSettings();
        $employees = $this->loadEmployees($employeeIds);
        $incompatibilityMap = $this->buildIncompatibilityMap();
        $historicalBoxMap = $this->buildHistoricalBoxMap($settings->total_boxes);
        $sameBoxHistoryPenalty = $this->sameBoxHistoryPenalty();

        $preconditionFailureMessage = $this->validatePreconditions($employees, $settings);

        if ($preconditionFailureMessage !== null) {
            $this->finishTelemetry(false);
            $distributionRun = $this->persistFailedRun($preconditionFailureMessage, 0, $employees, $settings);

            return DistributionExecutionResult::failed($distributionRun, $preconditionFailureMessage, 0);
        }

        ['distribution' => $bestDistribution, 'attempts_used' => $attemptsUsed] = $this->findBestDistribution(
            $employees,
            $incompatibilityMap,
            $historicalBoxMap,
            $sameBoxHistoryPenalty,
            $settings,
        );

        if ($bestDistribution === null) {
            $message = 'Não foi possível encontrar uma distribuição válida com os parâmetros atuais.';
            $this->finishTelemetry(false);
            $distributionRun = $this->persistFailedRun($message, $attemptsUsed, $employees, $settings);

            return DistributionExecutionResult::failed($distributionRun, $message, $attemptsUsed);
        }

        $successMessage = 'Distribuição executada com sucesso.';
        $this->finishTelemetry(true);
        $distributionRun = $this->persistSuccessfulRun($bestDistribution, $attemptsUsed, $successMessage);

        return DistributionExecutionResult::successful(
            $distributionRun,
            $successMessage,
            $attemptsUsed,
            $bestDistribution['score'],
        );
    }

    /**
     * Escolhe automaticamente os participantes dentro da capacidade configurada e executa a melhor distribuição.
     */
    public function executeAutomatically(): DistributionExecutionResult
    {
        $this->startTelemetry('automatic');

        $startedAt = microtime(true);
        $settings = $this->loadSettings();
        $employees = $this->loadEmployees();
        $incompatibilityMap = $this->buildIncompatibilityMap();
        $historicalBoxMap = $this->buildHistoricalBoxMap($settings->total_boxes);
        $sameBoxHistoryPenalty = $this->sameBoxHistoryPenalty();

        $preconditionFailureMessage = $this->validateAutomaticPreconditions($employees, $settings);

        if ($preconditionFailureMessage !== null) {
            $this->finishTelemetry(false);
            $distributionRun = $this->persistFailedRun($preconditionFailureMessage, 0, $employees, $settings);

            return DistributionExecutionResult::failed($distributionRun, $preconditionFailureMessage, 0);
        }

        if ($employees->count() <= $settings->totalCapacity()) {
            return $this->execute(null, 'automatic');
        }

        $candidateGroups = $this->buildAutomaticCandidateGroups($employees, $settings);
        $attemptsPerCandidate = max(1, (int) floor($settings->max_attempts / max(count($candidateGroups), 1)));
        $recentParticipationCounts = $this->buildRecentParticipationCountMap();
        $candidateResults = [];
        $attemptsUsed = 0;
        $automaticCandidateNumber = 0;

        if ($this->shouldSkipGlpkForAutomaticSelection()) {
            $this->skipGlpkForAutomaticSelection();
        }

        foreach ($candidateGroups as $candidateEmployees) {
            if ($attemptsUsed >= $settings->max_attempts) {
                break;
            }

            if ($this->shouldStopAutomaticCandidateSearch($startedAt)) {
                $this->telemetry['stopped_by_time_budget'] = true;

                Log::warning('Automatic distribution candidate search stopped before PHP max_execution_time.', [
                    'attempts_used' => $attemptsUsed,
                    'candidate_results' => count($candidateResults),
                    'solver_driver' => $this->solverDriver(),
                    'solver_timeout_seconds' => $this->solverTimeout(),
                    'max_execution_time' => (int) ini_get('max_execution_time'),
                ]);

                break;
            }

            $automaticCandidateNumber++;
            $remainingAttempts = $settings->max_attempts - $attemptsUsed;
            $candidateAttemptLimit = min($attemptsPerCandidate, $remainingAttempts);

            if ($this->shouldUsePhpForAutomaticCandidate()) {
                ['distribution' => $distribution, 'attempts_used' => $candidateAttempts] = $this->findBestDistributionWithPhp(
                    $candidateEmployees,
                    $incompatibilityMap,
                    $historicalBoxMap,
                    $sameBoxHistoryPenalty,
                    $settings,
                    $candidateAttemptLimit,
                );
            } else {
                ['distribution' => $distribution, 'attempts_used' => $candidateAttempts] = $this->findBestDistribution(
                    $candidateEmployees,
                    $incompatibilityMap,
                    $historicalBoxMap,
                    $sameBoxHistoryPenalty,
                    $settings,
                    $candidateAttemptLimit,
                );
            }

            $attemptsUsed += $candidateAttempts;

            if ($this->shouldShortCircuitAutomaticGlpk($automaticCandidateNumber)) {
                $this->shortCircuitAutomaticGlpk($automaticCandidateNumber);
            }

            if ($distribution === null) {
                continue;
            }

            $candidateResults[] = [
                'distribution' => $distribution,
                'employees' => $candidateEmployees,
                'participation_penalty' => $this->calculateRecentParticipationPenalty(
                    $candidateEmployees,
                    $recentParticipationCounts,
                ),
            ];
        }

        $bestCandidate = $this->chooseBestAutomaticCandidate($candidateResults);

        if ($bestCandidate === null) {
            $message = 'Não foi possível encontrar uma seleção automática válida com os parâmetros atuais.';
            $this->finishTelemetry(false);
            $distributionRun = $this->persistFailedRun($message, $attemptsUsed, $employees, $settings);

            return DistributionExecutionResult::failed($distributionRun, $message, $attemptsUsed);
        }

        $bestDistribution = $bestCandidate['distribution'];
        $message = 'Distribuição automática executada com sucesso.';
        $this->finishTelemetry(true);
        $distributionRun = $this->persistSuccessfulRun($bestDistribution, $attemptsUsed, $message);

        return DistributionExecutionResult::successful(
            $distributionRun,
            $message,
            $attemptsUsed,
            $bestDistribution['score'],
        );
    }

    /**
     * Carrega a configuração ativa da distribuição ou seus valores padrão.
     */
    protected function loadSettings(): DistributionSetting
    {
        return DistributionSetting::current();
    }

    /**
     * Carrega todos os colaboradores ou apenas os selecionados para a execução atual.
     *
     * @param  list<int>|null  $employeeIds
     */
    protected function loadEmployees(?array $employeeIds = null): Collection
    {
        $query = Employee::query()->orderBy('id');

        if ($employeeIds !== null) {
            $query->whereIn('id', array_values(array_unique(array_map('intval', $employeeIds))));
        }

        return $query->get();
    }

    /**
     * Embaralha os colaboradores para a tentativa atual.
     *
     * Mantido como método protegido para facilitar testes determinísticos.
     */
    protected function shuffleEmployeesForAttempt(Collection $employees, int $attempt): Collection
    {
        return $employees->shuffle();
    }

    /**
     * Valida se o contexto mínimo para execução está íntegro antes das tentativas.
     */
    protected function validatePreconditions(Collection $employees, DistributionSetting $settings): ?string
    {
        if ($settings->total_boxes < 1) {
            return 'A configuração de distribuição deve ter pelo menos 1 box.';
        }

        if ($settings->box_capacity < 1) {
            return 'A capacidade de cada box deve ser maior que zero.';
        }

        if ($settings->max_attempts < 1) {
            return 'O máximo de tentativas deve ser maior que zero.';
        }

        if ($employees->isEmpty()) {
            return 'Não há colaboradores cadastrados para distribuir.';
        }

        if ($employees->count() > $settings->totalCapacity()) {
            return 'A quantidade de colaboradores excede a capacidade total dos boxes configurados.';
        }

        return null;
    }

    /**
     * Valida o cenário da seleção automática sem rejeitar cadastros acima da capacidade.
     */
    protected function validateAutomaticPreconditions(Collection $employees, DistributionSetting $settings): ?string
    {
        if ($settings->total_boxes < 1) {
            return 'A configuração de distribuição deve ter pelo menos 1 box.';
        }

        if ($settings->box_capacity < 1) {
            return 'A capacidade de cada box deve ser maior que zero.';
        }

        if ($settings->max_attempts < 1) {
            return 'O máximo de tentativas deve ser maior que zero.';
        }

        if ($employees->isEmpty()) {
            return 'Não há colaboradores cadastrados para distribuir.';
        }

        return null;
    }

    /**
     * Monta um mapa bidirecional de incompatibilidades para consulta rápida durante o algoritmo.
     *
     * @return array<int, list<int>>
     */
    protected function buildIncompatibilityMap(): array
    {
        $map = [];

        EmployeeIncompatibility::query()
            ->get(['employee_id', 'incompatible_employee_id'])
            ->each(function (EmployeeIncompatibility $incompatibility) use (&$map): void {
                $employeeId = (int) $incompatibility->employee_id;
                $incompatibleEmployeeId = (int) $incompatibility->incompatible_employee_id;

                $map[$employeeId] ??= [];
                $map[$incompatibleEmployeeId] ??= [];

                $map[$employeeId][] = $incompatibleEmployeeId;
                $map[$incompatibleEmployeeId][] = $employeeId;
            });

        foreach ($map as $employeeId => $incompatibleIds) {
            $map[$employeeId] = array_values(array_map('intval', array_unique($incompatibleIds)));
        }

        return $map;
    }

    /**
     * Monta um mapa dos boxes visitados no ciclo atual de cada colaborador.
     *
     * Quando o colaborador completa todos os boxes, o ciclo reinicia e os boxes
     * antigos deixam de gerar penalidade.
     *
     * @return array<int, array<int, int>>
     */
    protected function buildHistoricalBoxMap(int $totalBoxes): array
    {
        if ($totalBoxes < 1) {
            return [];
        }

        $lookbackRuns = max((int) config('box_distribution.scoring.history_lookback_runs', 10), 0);

        if ($lookbackRuns === 0) {
            return [];
        }

        $runIds = DistributionRun::query()
            ->successful()
            ->latestExecuted()
            ->limit($lookbackRuns)
            ->pluck('id')
            ->reverse()
            ->values();

        if ($runIds->isEmpty()) {
            return [];
        }

        $map = [];
        $assignmentsByRun = DistributionAssignment::query()
            ->whereIn('distribution_run_id', $runIds)
            ->orderBy('id')
            ->get(['distribution_run_id', 'employee_id', 'box_number'])
            ->groupBy('distribution_run_id');

        foreach ($runIds as $runId) {
            foreach ($assignmentsByRun->get($runId, collect()) as $assignment) {
                $employeeId = (int) $assignment->employee_id;
                $boxNumber = (int) $assignment->box_number;

                $map[$employeeId] ??= [];
                $map[$employeeId][$boxNumber] = 1;

                if (count($map[$employeeId]) >= $totalBoxes) {
                    $map[$employeeId] = [];
                }
            }
        }

        return $map;
    }

    protected function sameBoxHistoryPenalty(): int
    {
        return max((int) config('box_distribution.scoring.same_box_history_penalty', 2), 0);
    }

    /**
     * Inicializa a estrutura vazia dos boxes para a tentativa corrente.
     *
     * @return array<int, array{box_number: int, employees: list<Employee>, total_productivity: int}>
     */
    protected function initializeBoxes(int $totalBoxes): array
    {
        $boxes = [];

        for ($boxNumber = 1; $boxNumber <= $totalBoxes; $boxNumber++) {
            $boxes[$boxNumber] = [
                'box_number' => $boxNumber,
                'employees' => [],
                'total_productivity' => 0,
            ];
        }

        return $boxes;
    }

    /**
     * Tenta distribuir os colaboradores em boxes respeitando capacidade e incompatibilidades.
     *
     * @return array{
     *     boxes: array<int, array{box_number: int, employees: list<Employee>, total_productivity: int}>,
     *     box_totals: array<int, int>,
     *     score: int,
     *     stats: array{
     *         total_employees: int,
     *         total_productivity: int,
     *         average_productivity: float,
     *         max_box_productivity: int,
     *         min_box_productivity: int,
     *         productivity_difference: int
     *     }
     * }|null
     */
    protected function tryDistribute(
        Collection $employees,
        array $incompatibilityMap,
        array $historicalBoxMap,
        int $sameBoxHistoryPenalty,
        int $totalBoxes,
        int $boxCapacity
    ): ?array {
        $boxes = $this->initializeBoxes($totalBoxes);

        foreach ($employees as $employee) {
            $candidateBoxNumbers = array_keys($boxes);

            usort($candidateBoxNumbers, function (int $leftBoxNumber, int $rightBoxNumber) use ($boxes, $employee, $historicalBoxMap, $sameBoxHistoryPenalty): int {
                $leftBox = $boxes[$leftBoxNumber];
                $rightBox = $boxes[$rightBoxNumber];
                $leftHistoryPenalty = $this->historicalBoxPenaltyForEmployee($employee, $leftBoxNumber, $historicalBoxMap, $sameBoxHistoryPenalty);
                $rightHistoryPenalty = $this->historicalBoxPenaltyForEmployee($employee, $rightBoxNumber, $historicalBoxMap, $sameBoxHistoryPenalty);

                return [$leftHistoryPenalty, $leftBox['total_productivity'], count($leftBox['employees']), $leftBox['box_number']]
                    <=> [$rightHistoryPenalty, $rightBox['total_productivity'], count($rightBox['employees']), $rightBox['box_number']];
            });

            $wasPlaced = false;

            foreach ($candidateBoxNumbers as $boxNumber) {
                if (count($boxes[$boxNumber]['employees']) >= $boxCapacity) {
                    continue;
                }

                if (! $this->canPlaceEmployeeInBox($employee, $boxes[$boxNumber]['employees'], $incompatibilityMap)) {
                    continue;
                }

                $boxes[$boxNumber]['employees'][] = $employee;
                $boxes[$boxNumber]['total_productivity'] += (int) $employee->productivity_level;
                $wasPlaced = true;

                break;
            }

            if (! $wasPlaced) {
                return null;
            }
        }

        return $this->summarizeDistribution($boxes, $employees, $totalBoxes, $historicalBoxMap, $sameBoxHistoryPenalty);
    }

    /**
     * Executa as tentativas de distribuição para um conjunto fixo de colaboradores.
     *
     * @return array{distribution: array<string, mixed>|null, attempts_used: int}
     */
    protected function findBestDistribution(
        Collection $employees,
        array $incompatibilityMap,
        array $historicalBoxMap,
        int $sameBoxHistoryPenalty,
        DistributionSetting $settings,
        ?int $maxAttempts = null
    ): array {
        if ($this->currentSolverDriver() === 'glpk') {
            $candidateStartedAt = microtime(true);
            $this->telemetry['candidate_groups_tested']++;

            $solverResult = $this->solveDistributionWithGlpk($this->buildDistributionProblem(
                $employees,
                $incompatibilityMap,
                $historicalBoxMap,
                $sameBoxHistoryPenalty,
                $settings,
            ));
            $candidateDurationMs = $this->millisecondsSince($candidateStartedAt);

            $this->telemetry['solver_duration_ms'] += $candidateDurationMs;
            $this->telemetry['solver_status'] = $solverResult->status->value;
            $this->telemetry['solver_diagnostics'][] = [
                'candidate' => $this->telemetry['candidate_groups_tested'],
                'driver' => 'glpk',
                'status' => $solverResult->status->value,
                'duration_ms' => $candidateDurationMs,
                'assignments' => count($solverResult->assignments),
                'objective_value' => $solverResult->objectiveValue,
                'message' => $solverResult->message,
            ];

            Log::info('Distribution solver candidate completed.', [
                'candidate' => $this->telemetry['candidate_groups_tested'],
                'driver' => 'glpk',
                'status' => $solverResult->status->value,
                'duration_ms' => $candidateDurationMs,
                'assignments' => count($solverResult->assignments),
                'objective_value' => $solverResult->objectiveValue,
                'message' => $solverResult->message,
            ]);

            if ($solverResult->isUsable()) {
                $distribution = $this->distributionFromSolverResult(
                    $solverResult,
                    $employees,
                    $incompatibilityMap,
                    $historicalBoxMap,
                    $sameBoxHistoryPenalty,
                    $settings,
                );

                if ($distribution !== null) {
                    return [
                        'distribution' => $distribution,
                        'attempts_used' => 1,
                    ];
                }
            }

            if ($this->solverFallbackDriver() !== 'php') {
                return [
                    'distribution' => null,
                    'attempts_used' => 1,
                ];
            }

            $this->telemetry['solver_used_fallback'] = true;

            Log::warning('Distribution solver fell back to PHP.', [
                'solver_status' => $solverResult->status->value,
                'solver_message' => $solverResult->message,
                'fallback_driver' => 'php',
            ]);
        }

        return $this->findBestDistributionWithPhp(
            $employees,
            $incompatibilityMap,
            $historicalBoxMap,
            $sameBoxHistoryPenalty,
            $settings,
            $maxAttempts,
        );
    }

    protected function solveDistributionWithGlpk(DistributionProblem $problem): DistributionSolverResult
    {
        return (new GlpkDistributionSolver)->solve($problem);
    }

    /**
     * @return array{distribution: array<string, mixed>|null, attempts_used: int}
     */
    protected function findBestDistributionWithPhp(
        Collection $employees,
        array $incompatibilityMap,
        array $historicalBoxMap,
        int $sameBoxHistoryPenalty,
        DistributionSetting $settings,
        ?int $maxAttempts = null
    ): array {
        $bestDistribution = null;
        $attemptsUsed = 0;
        $attemptLimit = max((int) ($maxAttempts ?? $settings->max_attempts), 1);

        for ($attempt = 1; $attempt <= $attemptLimit; $attempt++) {
            $attemptsUsed = $attempt;

            $distribution = $this->tryDistribute(
                $this->shuffleEmployeesForAttempt($employees, $attempt),
                $incompatibilityMap,
                $historicalBoxMap,
                $sameBoxHistoryPenalty,
                $settings->total_boxes,
                $settings->box_capacity,
            );

            if ($distribution === null) {
                continue;
            }

            if ($this->isBetterDistribution($distribution, $bestDistribution)) {
                $bestDistribution = $distribution;
            }

            if ($bestDistribution['score'] === 0) {
                break;
            }
        }

        return [
            'distribution' => $bestDistribution,
            'attempts_used' => $attemptsUsed,
        ];
    }

    protected function solverDriver(): string
    {
        return $this->normalizeSolverDriver(config('box_distribution.solver.driver', 'php'));
    }

    protected function automaticSolverDriver(): string
    {
        return $this->normalizeSolverDriver(config('box_distribution.solver.automatic_driver', 'php'));
    }

    protected function effectiveSolverDriver(string $distributionMode): string
    {
        return $distributionMode === 'automatic' ? $this->automaticSolverDriver() : $this->solverDriver();
    }

    protected function currentSolverDriver(): string
    {
        return $this->normalizeSolverDriver($this->telemetry['solver_driver'] ?? $this->solverDriver());
    }

    protected function normalizeSolverDriver(mixed $driver): string
    {
        $driver = strtolower((string) $driver);

        return in_array($driver, ['glpk', 'php'], true) ? $driver : 'php';
    }

    protected function solverFallbackDriver(): string
    {
        return strtolower((string) config('box_distribution.solver.fallback_driver', 'php'));
    }

    protected function startTelemetry(string $distributionMode): void
    {
        $this->telemetry = [
            'distribution_mode' => $distributionMode,
            'solver_driver' => $this->effectiveSolverDriver($distributionMode),
            'solver_status' => null,
            'solver_used_fallback' => false,
            'candidate_groups_tested' => 0,
            'execution_started_at' => microtime(true),
            'execution_duration_ms' => null,
            'solver_duration_ms' => 0,
            'stopped_by_time_budget' => false,
            'automatic_solver_skipped' => false,
            'automatic_glpk_short_circuited' => false,
            'solver_diagnostics' => [],
        ];
    }

    protected function finishTelemetry(bool $success): void
    {
        $this->telemetry['execution_duration_ms'] = $this->millisecondsSince(
            (float) ($this->telemetry['execution_started_at'] ?? microtime(true))
        );

        Log::info('Distribution execution completed.', [
            'success' => $success,
            'distribution_mode' => $this->telemetry['distribution_mode'] ?? null,
            'solver_driver' => $this->telemetry['solver_driver'] ?? null,
            'solver_status' => $this->telemetry['solver_status'] ?? null,
            'solver_used_fallback' => $this->telemetry['solver_used_fallback'] ?? false,
            'candidate_groups_tested' => $this->telemetry['candidate_groups_tested'] ?? 0,
            'execution_duration_ms' => $this->telemetry['execution_duration_ms'] ?? null,
            'solver_duration_ms' => $this->telemetry['solver_duration_ms'] ?? null,
            'stopped_by_time_budget' => $this->telemetry['stopped_by_time_budget'] ?? false,
        ]);
    }

    protected function telemetryForPersistence(): array
    {
        $diagnostics = array_slice($this->telemetry['solver_diagnostics'] ?? [], -10);

        return [
            'distribution_mode' => $this->telemetry['distribution_mode'] ?? null,
            'solver_driver' => $this->telemetry['solver_driver'] ?? $this->solverDriver(),
            'solver_status' => $this->telemetry['solver_status'] ?? null,
            'solver_used_fallback' => (bool) ($this->telemetry['solver_used_fallback'] ?? false),
            'candidate_groups_tested' => (int) ($this->telemetry['candidate_groups_tested'] ?? 0),
            'execution_duration_ms' => $this->telemetry['execution_duration_ms'] ?? null,
            'solver_duration_ms' => $this->telemetry['solver_duration_ms'] ?? null,
            'stopped_by_time_budget' => (bool) ($this->telemetry['stopped_by_time_budget'] ?? false),
            'solver_diagnostics' => $diagnostics === [] ? null : $diagnostics,
        ];
    }

    protected function millisecondsSince(float $startedAt): int
    {
        return max((int) round((microtime(true) - $startedAt) * 1000), 0);
    }

    protected function solverTimeout(): int
    {
        return max((int) config('box_distribution.solver.timeout_seconds', 10), 1);
    }

    protected function shouldStopAutomaticCandidateSearch(float $startedAt): bool
    {
        $maxExecutionTime = (int) ini_get('max_execution_time');

        if ($maxExecutionTime <= 0) {
            return false;
        }

        $elapsedSeconds = microtime(true) - $startedAt;
        $glpkIsAvailableForNextCandidate = $this->automaticSolverDriver() === 'glpk'
            && ! (bool) ($this->telemetry['automatic_glpk_short_circuited'] ?? false);
        $nextCandidateBudget = $glpkIsAvailableForNextCandidate ? $this->solverTimeout() : 1;
        $bufferSeconds = 5;

        return ($elapsedSeconds + $nextCandidateBudget + $bufferSeconds) >= $maxExecutionTime;
    }

    protected function shouldUsePhpForAutomaticCandidate(): bool
    {
        return $this->automaticSolverDriver() !== 'glpk'
            || (bool) ($this->telemetry['automatic_glpk_short_circuited'] ?? false);
    }

    protected function shouldSkipGlpkForAutomaticSelection(): bool
    {
        return $this->automaticSolverDriver() !== 'glpk'
            && $this->solverDriver() === 'glpk'
            && ! (bool) ($this->telemetry['automatic_solver_skipped'] ?? false);
    }

    protected function skipGlpkForAutomaticSelection(): void
    {
        $this->telemetry['automatic_solver_skipped'] = true;
        $this->telemetry['solver_diagnostics'][] = [
            'driver' => 'php',
            'event' => 'automatic_solver_configured_php',
            'message' => 'Selecao automatica configurada para usar PHP diretamente; GLPK nao foi chamado.',
        ];

        Log::info('Automatic distribution configured to use PHP solver directly.', [
            'configured_solver_driver' => $this->solverDriver(),
            'automatic_solver_driver' => $this->automaticSolverDriver(),
        ]);
    }

    protected function shouldShortCircuitAutomaticGlpk(int $automaticCandidateNumber): bool
    {
        return $automaticCandidateNumber === 1
            && $this->automaticSolverDriver() === 'glpk'
            && $this->solverFallbackDriver() === 'php'
            && ! (bool) ($this->telemetry['automatic_glpk_short_circuited'] ?? false)
            && ($this->telemetry['solver_status'] ?? null) === DistributionSolverStatus::Timeout->value;
    }

    protected function shortCircuitAutomaticGlpk(int $automaticCandidateNumber): void
    {
        $this->telemetry['automatic_glpk_short_circuited'] = true;
        $this->telemetry['solver_diagnostics'][] = [
            'candidate' => $automaticCandidateNumber,
            'driver' => 'glpk',
            'status' => DistributionSolverStatus::Timeout->value,
            'event' => 'automatic_glpk_short_circuit',
            'message' => 'GLPK desativado para os candidatos automaticos seguintes apos timeout no primeiro candidato.',
        ];

        Log::warning('Automatic distribution disabled GLPK for remaining candidates after first timeout.', [
            'candidate' => $automaticCandidateNumber,
            'solver_status' => DistributionSolverStatus::Timeout->value,
            'fallback_driver' => 'php',
        ]);
    }

    protected function buildDistributionProblem(
        Collection $employees,
        array $incompatibilityMap,
        array $historicalBoxMap,
        int $sameBoxHistoryPenalty,
        DistributionSetting $settings
    ): DistributionProblem {
        return new DistributionProblem(
            settings: new DistributionSolverSettings(
                totalBoxes: (int) $settings->total_boxes,
                boxCapacity: (int) $settings->box_capacity,
                maxAttempts: (int) $settings->max_attempts,
                sameBoxHistoryPenalty: $sameBoxHistoryPenalty,
            ),
            employees: $employees
                ->map(static fn (Employee $employee): DistributionSolverEmployee => new DistributionSolverEmployee(
                    id: (int) $employee->id,
                    name: (string) $employee->name,
                    productivityLevel: (int) $employee->productivity_level,
                ))
                ->values()
                ->all(),
            incompatibilityMap: $incompatibilityMap,
            historicalBoxMap: $historicalBoxMap,
        );
    }

    protected function distributionFromSolverResult(
        DistributionSolverResult $solverResult,
        Collection $employees,
        array $incompatibilityMap,
        array $historicalBoxMap,
        int $sameBoxHistoryPenalty,
        DistributionSetting $settings
    ): ?array {
        $employeeById = $employees->keyBy('id');
        $assignedEmployeeIds = [];
        $boxes = $this->initializeBoxes((int) $settings->total_boxes);

        foreach ($solverResult->assignments as $assignment) {
            if (! $assignment instanceof DistributionSolverAssignment) {
                return null;
            }

            if (! isset($boxes[$assignment->boxNumber])) {
                return null;
            }

            if (isset($assignedEmployeeIds[$assignment->employeeId])) {
                return null;
            }

            $employee = $employeeById->get($assignment->employeeId);

            if (! $employee instanceof Employee) {
                return null;
            }

            if (count($boxes[$assignment->boxNumber]['employees']) >= (int) $settings->box_capacity) {
                return null;
            }

            if (! $this->canPlaceEmployeeInBox($employee, $boxes[$assignment->boxNumber]['employees'], $incompatibilityMap)) {
                return null;
            }

            $boxes[$assignment->boxNumber]['employees'][] = $employee;
            $boxes[$assignment->boxNumber]['total_productivity'] += (int) $employee->productivity_level;
            $assignedEmployeeIds[$assignment->employeeId] = true;
        }

        if (count($assignedEmployeeIds) !== $employees->count()) {
            return null;
        }

        foreach ($employees as $employee) {
            if (! isset($assignedEmployeeIds[(int) $employee->id])) {
                return null;
            }
        }

        return $this->summarizeDistribution(
            $boxes,
            $employees,
            (int) $settings->total_boxes,
            $historicalBoxMap,
            $sameBoxHistoryPenalty,
        );
    }

    protected function isBetterDistribution(array $candidate, ?array $currentBest): bool
    {
        if ($currentBest === null) {
            return true;
        }

        return $this->distributionComparisonKey($candidate) < $this->distributionComparisonKey($currentBest);
    }

    /**
     * @return array{int, int, int}
     */
    protected function distributionComparisonKey(array $distribution): array
    {
        return [
            (int) ($distribution['stats']['productivity_difference'] ?? PHP_INT_MAX),
            (int) ($distribution['historical_penalty'] ?? PHP_INT_MAX),
            (int) ($distribution['score'] ?? PHP_INT_MAX),
        ];
    }

    /**
     * Escolhe o melhor candidato automático usando justiça dentro de uma tolerância produtiva dinâmica.
     *
     * @param  list<array{distribution: array<string, mixed>, employees: Collection<int, Employee>, participation_penalty: int}>  $candidateResults
     * @return array{distribution: array<string, mixed>, employees: Collection<int, Employee>, participation_penalty: int}|null
     */
    protected function chooseBestAutomaticCandidate(array $candidateResults): ?array
    {
        if ($candidateResults === []) {
            return null;
        }

        $bestProductivityDifference = min(array_map(
            static fn (array $candidate): int => (int) ($candidate['distribution']['stats']['productivity_difference'] ?? PHP_INT_MAX),
            $candidateResults,
        ));

        $tolerance = $this->calculateProductivityTolerance($candidateResults);
        $maximumAcceptedDifference = $bestProductivityDifference + $tolerance;
        $acceptableCandidates = array_values(array_filter(
            $candidateResults,
            static fn (array $candidate): bool => (int) ($candidate['distribution']['stats']['productivity_difference'] ?? PHP_INT_MAX) <= $maximumAcceptedDifference,
        ));

        usort($acceptableCandidates, fn (array $left, array $right): int => $this->automaticCandidateComparisonKey($left)
            <=> $this->automaticCandidateComparisonKey($right));

        return $acceptableCandidates[0] ?? null;
    }

    /**
     * @param  list<array{distribution: array<string, mixed>, employees: Collection<int, Employee>, participation_penalty: int}>  $candidateResults
     */
    protected function calculateProductivityTolerance(array $candidateResults): int
    {
        $averageProductivity = max(array_map(
            static fn (array $candidate): float => (float) ($candidate['distribution']['stats']['average_productivity'] ?? 0),
            $candidateResults,
        ));

        return max(2, (int) round($averageProductivity * 0.10));
    }

    /**
     * @param  array{distribution: array<string, mixed>, employees: Collection<int, Employee>, participation_penalty: int}  $candidate
     * @return array{int, int, int, int}
     */
    protected function automaticCandidateComparisonKey(array $candidate): array
    {
        $distribution = $candidate['distribution'];

        return [
            (int) $candidate['participation_penalty'],
            (int) ($distribution['stats']['productivity_difference'] ?? PHP_INT_MAX),
            (int) ($distribution['historical_penalty'] ?? PHP_INT_MAX),
            (int) ($distribution['score'] ?? PHP_INT_MAX) + (int) $candidate['participation_penalty'],
        ];
    }

    protected function buildAutomaticCandidateGroups(Collection $employees, DistributionSetting $settings): array
    {
        $capacity = $settings->totalCapacity();
        $maxGroups = max((int) config('box_distribution.scoring.automatic_selection_candidate_groups', 20), 1);
        $recentParticipationCounts = $this->buildRecentParticipationCountMap();
        $groups = [];
        $seen = [];

        $addGroup = static function (Collection $group) use (&$groups, &$seen, $capacity, $maxGroups): void {
            if (count($groups) >= $maxGroups) {
                return;
            }

            $group = $group->take($capacity)->values();

            if ($group->count() !== $capacity) {
                return;
            }

            $key = $group->pluck('id')->sort()->implode('-');

            if (isset($seen[$key])) {
                return;
            }

            $seen[$key] = true;
            $groups[] = $group;
        };

        $leastRecent = $employees
            ->sortBy([
                static fn (Employee $employee): int => $recentParticipationCounts[(int) $employee->id] ?? 0,
                static fn (Employee $employee): int => (int) $employee->id,
            ])
            ->values();

        $addGroup($leastRecent);

        $leastRecentMostProductive = $employees
            ->sortBy([
                static fn (Employee $employee): int => $recentParticipationCounts[(int) $employee->id] ?? 0,
                static fn (Employee $employee): int => -1 * (int) $employee->productivity_level,
                static fn (Employee $employee): int => (int) $employee->id,
            ])
            ->values();

        $addGroup($leastRecentMostProductive);

        $productive = $employees
            ->sortByDesc('productivity_level')
            ->values();
        $balancedByProductivity = collect();

        while ($productive->isNotEmpty() && $balancedByProductivity->count() < $capacity) {
            $balancedByProductivity->push($productive->shift());

            if ($productive->isNotEmpty() && $balancedByProductivity->count() < $capacity) {
                $balancedByProductivity->push($productive->pop());
            }
        }

        $addGroup(new Collection($balancedByProductivity->all()));

        for ($offset = 1; $offset < $employees->count() && count($groups) < $maxGroups; $offset++) {
            $rotated = new Collection(
                $leastRecent
                    ->slice($offset)
                    ->concat($leastRecent->slice(0, $offset))
                    ->values()
                    ->all()
            );

            $addGroup($rotated);
        }

        return $groups;
    }

    /**
     * @return array<int, int>
     */
    protected function buildRecentParticipationCountMap(): array
    {
        $lookbackRuns = max((int) config('box_distribution.scoring.history_lookback_runs', 10), 0);

        if ($lookbackRuns === 0) {
            return [];
        }

        $runIds = DistributionRun::query()
            ->successful()
            ->latestExecuted()
            ->limit($lookbackRuns)
            ->pluck('id');

        if ($runIds->isEmpty()) {
            return [];
        }

        return DistributionAssignment::query()
            ->whereIn('distribution_run_id', $runIds)
            ->select('employee_id', DB::raw('count(*) as participation_count'))
            ->groupBy('employee_id')
            ->pluck('participation_count', 'employee_id')
            ->map(static fn (int|string $count): int => (int) $count)
            ->all();
    }

    protected function calculateRecentParticipationPenalty(Collection $employees, ?array $participationCounts = null): int
    {
        $penalty = max((int) config('box_distribution.scoring.recent_participation_penalty', 3), 0);

        if ($penalty === 0) {
            return 0;
        }

        $participationCounts ??= $this->buildRecentParticipationCountMap();

        return $employees
            ->sum(static fn (Employee $employee): int => ($participationCounts[(int) $employee->id] ?? 0) * $penalty);
    }

    /**
     * Verifica se um colaborador pode ser colocado em determinado box.
     *
     * @param  list<Employee>  $boxEmployees
     */
    protected function canPlaceEmployeeInBox(Employee $employee, array $boxEmployees, array $incompatibilityMap): bool
    {
        $incompatibleIds = $incompatibilityMap[$employee->id] ?? [];

        foreach ($boxEmployees as $boxEmployee) {
            if (in_array((int) $boxEmployee->id, $incompatibleIds, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Consolida totais, score e estatísticas da distribuição obtida.
     *
     * @param  array<int, array{box_number: int, employees: list<Employee>, total_productivity: int}>  $boxes
     * @return array{
     *     boxes: array<int, array{box_number: int, employees: list<Employee>, total_productivity: int}>,
     *     box_totals: array<int, int>,
     *     score: int,
     *     stats: array{
     *         total_employees: int,
     *         total_productivity: int,
     *         average_productivity: float,
     *         max_box_productivity: int,
     *         min_box_productivity: int,
     *         productivity_difference: int
     *     }
     * }
     */
    protected function summarizeDistribution(array $boxes, Collection $employees, int $totalBoxes, array $historicalBoxMap = [], int $sameBoxHistoryPenalty = 0): array
    {
        $boxTotals = $this->calculateBoxTotals($boxes);
        $productivityDifference = $this->calculateScore($boxTotals);
        $historicalPenalty = $this->calculateHistoricalBoxPenalty($boxes, $historicalBoxMap, $sameBoxHistoryPenalty);
        $score = $productivityDifference + $historicalPenalty;

        return [
            'boxes' => $boxes,
            'box_totals' => $boxTotals,
            'score' => $score,
            'historical_penalty' => $historicalPenalty,
            'stats' => $this->buildRunStats($employees, $boxTotals, $totalBoxes),
        ];
    }

    /**
     * @param  array<int, array{box_number: int, employees: list<Employee>, total_productivity: int}>  $boxes
     * @param  array<int, array<int, int>>  $historicalBoxMap
     */
    protected function calculateHistoricalBoxPenalty(array $boxes, array $historicalBoxMap, int $sameBoxHistoryPenalty): int
    {
        if ($sameBoxHistoryPenalty === 0 || $historicalBoxMap === []) {
            return 0;
        }

        $penalty = 0;

        foreach ($boxes as $boxNumber => $box) {
            foreach ($box['employees'] as $employee) {
                $penalty += $this->historicalBoxPenaltyForEmployee($employee, (int) $boxNumber, $historicalBoxMap, $sameBoxHistoryPenalty);
            }
        }

        return $penalty;
    }

    /**
     * @param  array<int, array<int, int>>  $historicalBoxMap
     */
    protected function historicalBoxPenaltyForEmployee(Employee $employee, int $boxNumber, array $historicalBoxMap, int $sameBoxHistoryPenalty): int
    {
        if ($sameBoxHistoryPenalty === 0) {
            return 0;
        }

        return (int) ($historicalBoxMap[(int) $employee->id][$boxNumber] ?? 0) * $sameBoxHistoryPenalty;
    }

    /**
     * Retorna o total de produtividade de cada box.
     *
     * @param  array<int, array{box_number: int, employees: list<Employee>, total_productivity: int}>  $boxes
     * @return array<int, int>
     */
    protected function calculateBoxTotals(array $boxes): array
    {
        $totals = [];

        foreach ($boxes as $boxNumber => $box) {
            $totals[$boxNumber] = (int) $box['total_productivity'];
        }

        return $totals;
    }

    /**
     * Calcula o score da distribuição com base na diferença entre maior e menor box.
     *
     * @param  array<int, int>  $boxTotals
     */
    protected function calculateScore(array $boxTotals): int
    {
        if ($boxTotals === []) {
            return 0;
        }

        return max($boxTotals) - min($boxTotals);
    }

    /**
     * Monta as métricas que serão persistidas em DistributionRun.
     *
     * @param  array<int, int>  $boxTotals
     * @return array{
     *     total_employees: int,
     *     total_productivity: int,
     *     average_productivity: float,
     *     max_box_productivity: int,
     *     min_box_productivity: int,
     *     productivity_difference: int
     * }
     */
    protected function buildRunStats(Collection $employees, array $boxTotals, int $totalBoxes): array
    {
        $totalProductivity = (int) $employees->sum('productivity_level');
        $safeTotalBoxes = max($totalBoxes, 0);
        $averageProductivity = $safeTotalBoxes > 0
            ? round($totalProductivity / $safeTotalBoxes, 2)
            : 0.0;

        return [
            'total_employees' => $employees->count(),
            'total_productivity' => $totalProductivity,
            'average_productivity' => $averageProductivity,
            'max_box_productivity' => $boxTotals === [] ? 0 : max($boxTotals),
            'min_box_productivity' => $boxTotals === [] ? 0 : min($boxTotals),
            'productivity_difference' => $this->calculateScore($boxTotals),
        ];
    }

    /**
     * Persiste uma execução bem-sucedida e suas respectivas alocações em transação.
     *
     * @param array{
     *     boxes: array<int, array{box_number: int, employees: list<Employee>, total_productivity: int}>,
     *     box_totals: array<int, int>,
     *     score: int,
     *     stats: array{
     *         total_employees: int,
     *         total_productivity: int,
     *         average_productivity: float,
     *         max_box_productivity: int,
     *         min_box_productivity: int,
     *         productivity_difference: int
     *     }
     * } $bestDistribution
     */
    protected function persistSuccessfulRun(array $bestDistribution, int $attemptsUsed, string $message): DistributionRun
    {
        return DB::transaction(function () use ($bestDistribution, $attemptsUsed, $message): DistributionRun {
            $stats = $bestDistribution['stats'];
            $executedAt = now();
            $telemetry = $this->telemetryForPersistence();

            $distributionRun = DistributionRun::query()->create([
                'status' => DistributionRunStatus::Success->value,
                'total_employees' => $stats['total_employees'],
                'total_productivity' => $stats['total_productivity'],
                'average_productivity' => $stats['average_productivity'],
                'max_box_productivity' => $stats['max_box_productivity'],
                'min_box_productivity' => $stats['min_box_productivity'],
                'productivity_difference' => $stats['productivity_difference'],
                'attempts_used' => $attemptsUsed,
                'message' => $message,
                ...$telemetry,
                'ai_justification_status' => $this->shouldGenerateAiJustification() ? 'queued' : 'disabled',
                'executed_at' => $executedAt,
            ]);

            foreach ($bestDistribution['boxes'] as $boxNumber => $box) {
                foreach ($box['employees'] as $employee) {
                    DistributionAssignment::query()->create([
                        'distribution_run_id' => $distributionRun->id,
                        'box_number' => $boxNumber,
                        'employee_id' => $employee->id,
                        'productivity_snapshot' => (int) $employee->productivity_level,
                    ]);
                }
            }

            if ($this->shouldGenerateAiJustification()) {
                GenerateDistributionJustification::dispatch($distributionRun->id)->afterCommit();
            }

            return $distributionRun;
        });
    }

    protected function shouldGenerateAiJustification(): bool
    {
        return (bool) config('services.openai.justification_enabled')
            && filled(config('services.openai.api_key'));
    }

    /**
     * Persiste uma execução com falha para auditoria operacional.
     */
    protected function persistFailedRun(string $message, int $attemptsUsed, Collection $employees, DistributionSetting $settings): DistributionRun
    {
        $safeTotalBoxes = max((int) $settings->total_boxes, 0);
        $emptyBoxTotals = $safeTotalBoxes > 0 ? array_fill(1, $safeTotalBoxes, 0) : [];
        $stats = $this->buildRunStats($employees, $emptyBoxTotals, $safeTotalBoxes);
        $telemetry = $this->telemetryForPersistence();

        return DB::transaction(function () use ($message, $attemptsUsed, $stats, $telemetry): DistributionRun {
            return DistributionRun::query()->create([
                'status' => DistributionRunStatus::Failed->value,
                'total_employees' => $stats['total_employees'],
                'total_productivity' => $stats['total_productivity'],
                'average_productivity' => $stats['average_productivity'],
                'max_box_productivity' => $stats['max_box_productivity'],
                'min_box_productivity' => $stats['min_box_productivity'],
                'productivity_difference' => $stats['productivity_difference'],
                'attempts_used' => $attemptsUsed,
                'message' => $message,
                ...$telemetry,
                'executed_at' => now(),
            ]);
        });
    }
}
