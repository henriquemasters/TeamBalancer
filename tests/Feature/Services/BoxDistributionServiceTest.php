<?php

namespace Tests\Feature\Services;

use App\Enums\DistributionRunStatus;
use App\Models\DistributionRun;
use App\Models\DistributionSetting;
use App\Models\Employee;
use App\Models\EmployeeIncompatibility;
use App\Services\BoxDistributionService;
use App\Services\Distribution\Data\DistributionProblem;
use App\Services\Distribution\Data\DistributionSolverResult;
use App\Services\Distribution\Data\DistributionSolverStatus;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoxDistributionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'box_distribution.scoring.same_box_history_penalty' => 2,
            'box_distribution.scoring.history_lookback_runs' => 10,
            'box_distribution.scoring.automatic_selection_candidate_groups' => 20,
            'box_distribution.scoring.recent_participation_penalty' => 3,
            'box_distribution.solver.driver' => 'php',
            'box_distribution.solver.automatic_driver' => 'php',
            'box_distribution.solver.glpk_binary' => 'glpsol',
            'box_distribution.solver.timeout_seconds' => 10,
            'box_distribution.solver.fallback_driver' => 'php',
        ]);
    }

    public function test_it_returns_failed_result_when_there_are_no_employees(): void
    {
        $service = new BoxDistributionService;

        $result = $service->execute();

        $this->assertFalse($result->success);
        $this->assertSame('Não há colaboradores cadastrados para distribuir.', $result->message);
        $this->assertSame(0, $result->attemptsUsed);
        $this->assertNotNull($result->distributionRunId);

        $distributionRun = DistributionRun::query()->findOrFail($result->distributionRunId);

        $this->assertSame(DistributionRunStatus::Failed->value, $distributionRun->status);
        $this->assertSame(0, $distributionRun->total_employees);
        $this->assertSame(0, $distributionRun->total_productivity);
    }

    public function test_it_returns_failed_result_when_employee_count_exceeds_capacity(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 1,
            'box_capacity' => 2,
            'max_attempts' => 10,
            'is_active' => true,
        ]);

        $this->createEmployee('A', 10);
        $this->createEmployee('B', 9);
        $this->createEmployee('C', 8);

        $service = new BoxDistributionService;

        $result = $service->execute();

        $this->assertFalse($result->success);
        $this->assertSame('A quantidade de colaboradores excede a capacidade total dos boxes configurados.', $result->message);

        $distributionRun = DistributionRun::query()->findOrFail($result->distributionRunId);

        $this->assertSame(DistributionRunStatus::Failed->value, $distributionRun->status);
        $this->assertSame(3, $distributionRun->total_employees);
        $this->assertSame(27, $distributionRun->total_productivity);
    }

    public function test_it_persists_a_valid_distribution_respecting_capacity_and_incompatibilities(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 2,
            'max_attempts' => 50,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 10);
        $employeeB = $this->createEmployee('B', 8);
        $employeeC = $this->createEmployee('C', 7);
        $employeeD = $this->createEmployee('D', 5);

        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeB->id,
            'is_mandatory' => true,
        ]);

        $service = new BoxDistributionService;

        $result = $service->execute();

        $this->assertTrue($result->success);
        $this->assertNotNull($result->distributionRunId);
        $this->assertNotNull($result->score);

        $distributionRun = DistributionRun::query()
            ->with(['assignments.employee'])
            ->findOrFail($result->distributionRunId);

        $this->assertSame(DistributionRunStatus::Success->value, $distributionRun->status);
        $this->assertSame(4, $distributionRun->assignments->count());
        $this->assertSame($distributionRun->productivity_difference, $result->score);

        $assignmentsByBox = $distributionRun->assignments->groupBy('box_number');

        foreach ($assignmentsByBox as $assignments) {
            $this->assertLessThanOrEqual(2, $assignments->count());
        }

        $boxOfA = $distributionRun->assignments->firstWhere('employee_id', $employeeA->id)?->box_number;
        $boxOfB = $distributionRun->assignments->firstWhere('employee_id', $employeeB->id)?->box_number;

        $this->assertNotNull($boxOfA);
        $this->assertNotNull($boxOfB);
        $this->assertNotSame($boxOfA, $boxOfB);
    }

    public function test_it_distributes_only_selected_employees(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 2,
            'max_attempts' => 100,
            'is_active' => true,
        ]);

        $selectedEmployees = Employee::factory()->count(3)->create();
        $unselectedEmployee = Employee::factory()->create();

        $service = new BoxDistributionService;

        $result = $service->execute($selectedEmployees->pluck('id')->all());

        $this->assertTrue($result->success);

        $distributionRun = DistributionRun::query()
            ->with('assignments')
            ->findOrFail($result->distributionRunId);

        $this->assertSame(3, $distributionRun->total_employees);
        $this->assertSame(3, $distributionRun->assignments->count());
        $this->assertEqualsCanonicalizing(
            $selectedEmployees->pluck('id')->all(),
            $distributionRun->assignments->pluck('employee_id')->all(),
        );
        $this->assertDatabaseMissing('distribution_assignments', [
            'distribution_run_id' => $distributionRun->id,
            'employee_id' => $unselectedEmployee->id,
        ]);
    }

    public function test_it_falls_back_to_php_solver_when_glpk_fails(): void
    {
        config([
            'box_distribution.solver.driver' => 'glpk',
            'box_distribution.solver.glpk_binary' => 'missing-glpsol-binary',
            'box_distribution.solver.fallback_driver' => 'php',
        ]);

        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 1,
            'max_attempts' => 10,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 5);
        $employeeB = $this->createEmployee('B', 5);

        $service = new BoxDistributionService;

        $result = $service->execute();

        $this->assertTrue($result->success);

        $distributionRun = DistributionRun::query()
            ->with('assignments')
            ->findOrFail($result->distributionRunId);

        $this->assertSame(2, $distributionRun->assignments->count());
        $this->assertSame('manual', $distributionRun->distribution_mode);
        $this->assertSame('glpk', $distributionRun->solver_driver);
        $this->assertSame('error', $distributionRun->solver_status);
        $this->assertTrue($distributionRun->solver_used_fallback);
        $this->assertSame(1, $distributionRun->candidate_groups_tested);
        $this->assertNotNull($distributionRun->execution_duration_ms);
        $this->assertNotNull($distributionRun->solver_duration_ms);
        $this->assertIsArray($distributionRun->solver_diagnostics);
        $this->assertEqualsCanonicalizing(
            [$employeeA->id, $employeeB->id],
            $distributionRun->assignments->pluck('employee_id')->all(),
        );
    }

    public function test_automatic_selection_short_circuits_glpk_after_first_candidate_timeout(): void
    {
        $previousSolverConfig = config('box_distribution.solver');

        try {
            config([
                'box_distribution.solver.driver' => 'glpk',
                'box_distribution.solver.automatic_driver' => 'glpk',
                'box_distribution.solver.fallback_driver' => 'php',
            ]);

            DistributionSetting::query()->create([
                'total_boxes' => 2,
                'box_capacity' => 1,
                'max_attempts' => 4,
                'is_active' => true,
            ]);

            $employeeA = $this->createEmployee('A', 5);
            $employeeB = $this->createEmployee('B', 5);
            $employeeC = $this->createEmployee('C', 5);

            $service = new class([$employeeA, $employeeB], [$employeeC, $employeeB]) extends BoxDistributionService
            {
                private int $glpkCalls = 0;

                /**
                 * @param  list<Employee>  $firstGroup
                 * @param  list<Employee>  $secondGroup
                 */
                public function __construct(private array $firstGroup, private array $secondGroup) {}

                public function glpkCalls(): int
                {
                    return $this->glpkCalls;
                }

                protected function buildAutomaticCandidateGroups(EloquentCollection $employees, DistributionSetting $settings): array
                {
                    return [
                        new EloquentCollection($this->firstGroup),
                        new EloquentCollection($this->secondGroup),
                    ];
                }

                protected function solveDistributionWithGlpk(DistributionProblem $problem): DistributionSolverResult
                {
                    $this->glpkCalls++;

                    return new DistributionSolverResult(
                        status: DistributionSolverStatus::Timeout,
                        message: 'Simulated timeout.',
                    );
                }
            };

            $result = $service->executeAutomatically();

            $this->assertTrue($result->success);
            $this->assertSame(1, $service->glpkCalls());

            $distributionRun = DistributionRun::query()->findOrFail($result->distributionRunId);

            $this->assertSame('automatic', $distributionRun->distribution_mode);
            $this->assertSame('glpk', $distributionRun->solver_driver);
            $this->assertSame('timeout', $distributionRun->solver_status);
            $this->assertTrue($distributionRun->solver_used_fallback);
            $this->assertSame(1, $distributionRun->candidate_groups_tested);
            $this->assertContains(
                'automatic_glpk_short_circuit',
                collect($distributionRun->solver_diagnostics)->pluck('event')->filter()->all(),
            );
        } finally {
            config(['box_distribution.solver' => $previousSolverConfig]);
        }
    }

    public function test_automatic_selection_uses_php_directly_when_configured(): void
    {
        $previousSolverConfig = config('box_distribution.solver');

        try {
            config([
                'box_distribution.solver.driver' => 'glpk',
                'box_distribution.solver.automatic_driver' => 'php',
                'box_distribution.solver.fallback_driver' => 'php',
            ]);

            DistributionSetting::query()->create([
                'total_boxes' => 2,
                'box_capacity' => 1,
                'max_attempts' => 4,
                'is_active' => true,
            ]);

            $employeeA = $this->createEmployee('A', 5);
            $employeeB = $this->createEmployee('B', 5);
            $employeeC = $this->createEmployee('C', 5);

            $service = new class([$employeeA, $employeeB], [$employeeC, $employeeB]) extends BoxDistributionService
            {
                private int $glpkCalls = 0;

                /**
                 * @param  list<Employee>  $firstGroup
                 * @param  list<Employee>  $secondGroup
                 */
                public function __construct(private array $firstGroup, private array $secondGroup) {}

                public function glpkCalls(): int
                {
                    return $this->glpkCalls;
                }

                protected function buildAutomaticCandidateGroups(EloquentCollection $employees, DistributionSetting $settings): array
                {
                    return [
                        new EloquentCollection($this->firstGroup),
                        new EloquentCollection($this->secondGroup),
                    ];
                }

                protected function solveDistributionWithGlpk(DistributionProblem $problem): DistributionSolverResult
                {
                    $this->glpkCalls++;

                    return new DistributionSolverResult(
                        status: DistributionSolverStatus::Timeout,
                        message: 'GLPK should not be called.',
                    );
                }
            };

            $result = $service->executeAutomatically();

            $this->assertTrue($result->success);
            $this->assertSame(0, $service->glpkCalls());

            $distributionRun = DistributionRun::query()->findOrFail($result->distributionRunId);

            $this->assertSame('automatic', $distributionRun->distribution_mode);
            $this->assertSame('php', $distributionRun->solver_driver);
            $this->assertNull($distributionRun->solver_status);
            $this->assertFalse($distributionRun->solver_used_fallback);
            $this->assertSame(0, $distributionRun->candidate_groups_tested);
            $this->assertContains(
                'automatic_solver_configured_php',
                collect($distributionRun->solver_diagnostics)->pluck('event')->filter()->all(),
            );
        } finally {
            config(['box_distribution.solver' => $previousSolverConfig]);
        }
    }

    public function test_it_automatically_selects_participants_within_capacity_prioritizing_rotation(): void
    {
        config([
            'box_distribution.scoring.recent_participation_penalty' => 10,
            'box_distribution.scoring.history_lookback_runs' => 10,
        ]);

        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 1,
            'max_attempts' => 10,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 5);
        $employeeB = $this->createEmployee('B', 5);
        $employeeC = $this->createEmployee('C', 5);

        $previousRun = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 2,
            'total_productivity' => 10,
            'average_productivity' => 5,
            'max_box_productivity' => 5,
            'min_box_productivity' => 5,
            'productivity_difference' => 0,
            'attempts_used' => 1,
            'message' => 'Distribuicao anterior.',
            'executed_at' => now()->subDay(),
        ]);

        $previousRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employeeA->id,
            'productivity_snapshot' => 5,
        ]);
        $previousRun->assignments()->create([
            'box_number' => 2,
            'employee_id' => $employeeB->id,
            'productivity_snapshot' => 5,
        ]);

        $service = new BoxDistributionService;

        $result = $service->executeAutomatically();

        $this->assertTrue($result->success);

        $distributionRun = DistributionRun::query()
            ->with('assignments')
            ->findOrFail($result->distributionRunId);

        $this->assertSame(2, $distributionRun->total_employees);
        $this->assertSame(2, $distributionRun->assignments->count());
        $this->assertContains($employeeC->id, $distributionRun->assignments->pluck('employee_id')->all());
    }

    public function test_it_records_a_failed_run_when_no_valid_distribution_exists(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 2,
            'max_attempts' => 5,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 10);
        $employeeB = $this->createEmployee('B', 9);
        $employeeC = $this->createEmployee('C', 8);

        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeB->id,
            'is_mandatory' => true,
        ]);
        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeC->id,
            'is_mandatory' => true,
        ]);
        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeB->id,
            'incompatible_employee_id' => $employeeC->id,
            'is_mandatory' => true,
        ]);

        $service = new BoxDistributionService;

        $result = $service->execute();

        $this->assertFalse($result->success);
        $this->assertSame('Não foi possível encontrar uma distribuição válida com os parâmetros atuais.', $result->message);
        $this->assertSame(5, $result->attemptsUsed);

        $distributionRun = DistributionRun::query()->findOrFail($result->distributionRunId);

        $this->assertSame(DistributionRunStatus::Failed->value, $distributionRun->status);
        $this->assertSame(5, $distributionRun->attempts_used);
        $this->assertDatabaseCount('distribution_assignments', 0);
    }

    public function test_it_keeps_the_lowest_score_distribution_found_across_attempts(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 3,
            'box_capacity' => 2,
            'max_attempts' => 2,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 10);
        $employeeB = $this->createEmployee('B', 9);
        $employeeC = $this->createEmployee('C', 8);
        $employeeD = $this->createEmployee('D', 1);
        $employeeE = $this->createEmployee('E', 1);
        $employeeF = $this->createEmployee('F', 1);

        $service = new class([$employeeA, $employeeB, $employeeC, $employeeD, $employeeE, $employeeF]) extends BoxDistributionService
        {
            /**
             * @var list<Employee>
             */
            private array $employees;

            private int $callCount = 0;

            /**
             * @param  list<Employee>  $employees
             */
            public function __construct(array $employees)
            {
                $this->employees = $employees;
            }

            protected function tryDistribute(
                EloquentCollection $employees,
                array $incompatibilityMap,
                array $historicalBoxMap,
                int $sameBoxHistoryPenalty,
                int $totalBoxes,
                int $boxCapacity
            ): ?array {
                $this->callCount++;

                $firstAttemptBoxes = [
                    1 => ['box_number' => 1, 'employees' => [$this->employees[0], $this->employees[1]], 'total_productivity' => 19],
                    2 => ['box_number' => 2, 'employees' => [$this->employees[2], $this->employees[3]], 'total_productivity' => 9],
                    3 => ['box_number' => 3, 'employees' => [$this->employees[4], $this->employees[5]], 'total_productivity' => 2],
                ];

                $secondAttemptBoxes = [
                    1 => ['box_number' => 1, 'employees' => [$this->employees[0], $this->employees[3]], 'total_productivity' => 11],
                    2 => ['box_number' => 2, 'employees' => [$this->employees[1], $this->employees[4]], 'total_productivity' => 10],
                    3 => ['box_number' => 3, 'employees' => [$this->employees[2], $this->employees[5]], 'total_productivity' => 9],
                ];

                if ($this->callCount === 1) {
                    return $this->summarizeDistribution($firstAttemptBoxes, new EloquentCollection($this->employees), $totalBoxes);
                }

                return $this->summarizeDistribution($secondAttemptBoxes, new EloquentCollection($this->employees), $totalBoxes);
            }
        };

        $result = $service->execute();

        $this->assertTrue($result->success);
        $this->assertSame(2, $result->score);
        $this->assertSame(2, $result->attemptsUsed);

        $distributionRun = DistributionRun::query()->findOrFail($result->distributionRunId);

        $this->assertSame(2, $distributionRun->productivity_difference);
    }

    public function test_it_prefers_lower_productivity_difference_over_lower_historical_penalty(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 1,
            'max_attempts' => 2,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 10);
        $employeeB = $this->createEmployee('B', 1);

        $service = new class([$employeeA, $employeeB]) extends BoxDistributionService
        {
            /**
             * @var list<Employee>
             */
            private array $employees;

            private int $callCount = 0;

            /**
             * @param  list<Employee>  $employees
             */
            public function __construct(array $employees)
            {
                $this->employees = $employees;
            }

            protected function tryDistribute(
                EloquentCollection $employees,
                array $incompatibilityMap,
                array $historicalBoxMap,
                int $sameBoxHistoryPenalty,
                int $totalBoxes,
                int $boxCapacity
            ): ?array {
                $this->callCount++;

                $boxes = [
                    1 => ['box_number' => 1, 'employees' => [$this->employees[0]], 'total_productivity' => 10],
                    2 => ['box_number' => 2, 'employees' => [$this->employees[1]], 'total_productivity' => 1],
                ];

                if ($this->callCount === 1) {
                    return $this->distributionForTest($boxes, 5, 0);
                }

                return $this->distributionForTest($boxes, 1, 10);
            }

            private function distributionForTest(array $boxes, int $productivityDifference, int $historicalPenalty): array
            {
                return [
                    'boxes' => $boxes,
                    'box_totals' => array_map(static fn (array $box): int => $box['total_productivity'], $boxes),
                    'score' => $productivityDifference + $historicalPenalty,
                    'historical_penalty' => $historicalPenalty,
                    'stats' => [
                        'total_employees' => 2,
                        'total_productivity' => 11,
                        'average_productivity' => 5.5,
                        'max_box_productivity' => 10,
                        'min_box_productivity' => 1,
                        'productivity_difference' => $productivityDifference,
                    ],
                ];
            }
        };

        $result = $service->execute();

        $this->assertTrue($result->success);

        $distributionRun = DistributionRun::query()->findOrFail($result->distributionRunId);

        $this->assertSame(1, $distributionRun->productivity_difference);
        $this->assertSame(11, $result->score);
    }

    public function test_it_uses_historical_penalty_as_tiebreaker_when_productivity_difference_matches(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 1,
            'max_attempts' => 2,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 5);
        $employeeB = $this->createEmployee('B', 5);

        $service = new class([$employeeA, $employeeB]) extends BoxDistributionService
        {
            /**
             * @var list<Employee>
             */
            private array $employees;

            private int $callCount = 0;

            /**
             * @param  list<Employee>  $employees
             */
            public function __construct(array $employees)
            {
                $this->employees = $employees;
            }

            protected function tryDistribute(
                EloquentCollection $employees,
                array $incompatibilityMap,
                array $historicalBoxMap,
                int $sameBoxHistoryPenalty,
                int $totalBoxes,
                int $boxCapacity
            ): ?array {
                $this->callCount++;

                $boxes = [
                    1 => ['box_number' => 1, 'employees' => [$this->employees[0]], 'total_productivity' => 5],
                    2 => ['box_number' => 2, 'employees' => [$this->employees[1]], 'total_productivity' => 5],
                ];

                if ($this->callCount === 1) {
                    return $this->distributionForTest($boxes, 2, 10);
                }

                return $this->distributionForTest($boxes, 2, 0);
            }

            private function distributionForTest(array $boxes, int $productivityDifference, int $historicalPenalty): array
            {
                return [
                    'boxes' => $boxes,
                    'box_totals' => array_map(static fn (array $box): int => $box['total_productivity'], $boxes),
                    'score' => $productivityDifference + $historicalPenalty,
                    'historical_penalty' => $historicalPenalty,
                    'stats' => [
                        'total_employees' => 2,
                        'total_productivity' => 10,
                        'average_productivity' => 5,
                        'max_box_productivity' => 5,
                        'min_box_productivity' => 5,
                        'productivity_difference' => $productivityDifference,
                    ],
                ];
            }
        };

        $result = $service->execute();

        $this->assertTrue($result->success);
        $this->assertSame(2, $result->score);
    }

    public function test_automatic_selection_rejects_fairness_when_productivity_difference_exceeds_dynamic_tolerance(): void
    {
        config([
            'box_distribution.scoring.recent_participation_penalty' => 100,
            'box_distribution.scoring.history_lookback_runs' => 10,
        ]);

        DistributionSetting::query()->create([
            'total_boxes' => 1,
            'box_capacity' => 2,
            'max_attempts' => 2,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 10);
        $employeeB = $this->createEmployee('B', 1);
        $employeeC = $this->createEmployee('C', 5);
        $employeeD = $this->createEmployee('D', 5);

        $previousRun = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 2,
            'total_productivity' => 10,
            'average_productivity' => 10,
            'max_box_productivity' => 10,
            'min_box_productivity' => 10,
            'productivity_difference' => 0,
            'attempts_used' => 1,
            'message' => 'Distribuicao anterior.',
            'executed_at' => now()->subDay(),
        ]);

        $previousRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employeeC->id,
            'productivity_snapshot' => 5,
        ]);
        $previousRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employeeD->id,
            'productivity_snapshot' => 5,
        ]);

        $service = new class([$employeeA, $employeeB], [$employeeC, $employeeD]) extends BoxDistributionService
        {
            /**
             * @param  list<Employee>  $firstGroup
             * @param  list<Employee>  $secondGroup
             */
            public function __construct(private array $firstGroup, private array $secondGroup) {}

            protected function buildAutomaticCandidateGroups(EloquentCollection $employees, DistributionSetting $settings): array
            {
                return [
                    new EloquentCollection($this->firstGroup),
                    new EloquentCollection($this->secondGroup),
                ];
            }

            protected function tryDistribute(
                EloquentCollection $employees,
                array $incompatibilityMap,
                array $historicalBoxMap,
                int $sameBoxHistoryPenalty,
                int $totalBoxes,
                int $boxCapacity
            ): ?array {
                $employeeIds = $employees->pluck('id')->all();
                $productivityDifference = in_array($this->firstGroup[0]->id, $employeeIds, true) ? 9 : 0;
                $totalProductivity = (int) $employees->sum('productivity_level');

                return [
                    'boxes' => [
                        1 => [
                            'box_number' => 1,
                            'employees' => $employees->all(),
                            'total_productivity' => $totalProductivity,
                        ],
                    ],
                    'box_totals' => [1 => $totalProductivity],
                    'score' => $productivityDifference,
                    'historical_penalty' => 0,
                    'stats' => [
                        'total_employees' => 2,
                        'total_productivity' => $totalProductivity,
                        'average_productivity' => $totalProductivity,
                        'max_box_productivity' => $totalProductivity,
                        'min_box_productivity' => $totalProductivity,
                        'productivity_difference' => $productivityDifference,
                    ],
                ];
            }
        };

        $result = $service->executeAutomatically();

        $this->assertTrue($result->success);

        $distributionRun = DistributionRun::query()
            ->with('assignments')
            ->findOrFail($result->distributionRunId);

        $this->assertSame(0, $distributionRun->productivity_difference);
        $this->assertEqualsCanonicalizing(
            [$employeeC->id, $employeeD->id],
            $distributionRun->assignments->pluck('employee_id')->all(),
        );
    }

    public function test_automatic_selection_prefers_recent_participation_when_productivity_difference_is_within_dynamic_tolerance(): void
    {
        config([
            'box_distribution.scoring.recent_participation_penalty' => 100,
            'box_distribution.scoring.history_lookback_runs' => 10,
        ]);

        DistributionSetting::query()->create([
            'total_boxes' => 1,
            'box_capacity' => 2,
            'max_attempts' => 2,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 6);
        $employeeB = $this->createEmployee('B', 4);
        $employeeC = $this->createEmployee('C', 5);
        $employeeD = $this->createEmployee('D', 5);

        $previousRun = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 2,
            'total_productivity' => 10,
            'average_productivity' => 10,
            'max_box_productivity' => 10,
            'min_box_productivity' => 10,
            'productivity_difference' => 0,
            'attempts_used' => 1,
            'message' => 'Distribuicao anterior.',
            'executed_at' => now()->subDay(),
        ]);

        $previousRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employeeC->id,
            'productivity_snapshot' => 5,
        ]);
        $previousRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employeeD->id,
            'productivity_snapshot' => 5,
        ]);

        $service = new class([$employeeA, $employeeB], [$employeeC, $employeeD]) extends BoxDistributionService
        {
            /**
             * @param  list<Employee>  $firstGroup
             * @param  list<Employee>  $secondGroup
             */
            public function __construct(private array $firstGroup, private array $secondGroup) {}

            protected function buildAutomaticCandidateGroups(EloquentCollection $employees, DistributionSetting $settings): array
            {
                return [
                    new EloquentCollection($this->firstGroup),
                    new EloquentCollection($this->secondGroup),
                ];
            }

            protected function tryDistribute(
                EloquentCollection $employees,
                array $incompatibilityMap,
                array $historicalBoxMap,
                int $sameBoxHistoryPenalty,
                int $totalBoxes,
                int $boxCapacity
            ): ?array {
                $employeeIds = $employees->pluck('id')->all();
                $productivityDifference = in_array($this->firstGroup[0]->id, $employeeIds, true) ? 2 : 0;
                $totalProductivity = (int) $employees->sum('productivity_level');

                return [
                    'boxes' => [
                        1 => [
                            'box_number' => 1,
                            'employees' => $employees->all(),
                            'total_productivity' => $totalProductivity,
                        ],
                    ],
                    'box_totals' => [1 => $totalProductivity],
                    'score' => $productivityDifference,
                    'historical_penalty' => 0,
                    'stats' => [
                        'total_employees' => 2,
                        'total_productivity' => $totalProductivity,
                        'average_productivity' => $totalProductivity,
                        'max_box_productivity' => $totalProductivity,
                        'min_box_productivity' => $totalProductivity,
                        'productivity_difference' => $productivityDifference,
                    ],
                ];
            }
        };

        $result = $service->executeAutomatically();

        $this->assertTrue($result->success);

        $distributionRun = DistributionRun::query()
            ->with('assignments')
            ->findOrFail($result->distributionRunId);

        $this->assertSame(2, $distributionRun->productivity_difference);
        $this->assertEqualsCanonicalizing(
            [$employeeA->id, $employeeB->id],
            $distributionRun->assignments->pluck('employee_id')->all(),
        );
    }

    public function test_it_penalizes_repeating_the_same_box_from_previous_distributions(): void
    {
        config([
            'box_distribution.scoring.same_box_history_penalty' => 10,
            'box_distribution.scoring.history_lookback_runs' => 10,
        ]);

        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 1,
            'max_attempts' => 1,
            'is_active' => true,
        ]);

        $employeeA = $this->createEmployee('A', 5);
        $employeeB = $this->createEmployee('B', 5);

        $previousRun = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 2,
            'total_productivity' => 10,
            'average_productivity' => 5,
            'max_box_productivity' => 5,
            'min_box_productivity' => 5,
            'productivity_difference' => 0,
            'attempts_used' => 1,
            'message' => 'Distribuição anterior.',
            'executed_at' => now()->subDay(),
        ]);

        $previousRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employeeA->id,
            'productivity_snapshot' => 5,
        ]);
        $previousRun->assignments()->create([
            'box_number' => 2,
            'employee_id' => $employeeB->id,
            'productivity_snapshot' => 5,
        ]);

        $service = new class extends BoxDistributionService
        {
            protected function shuffleEmployeesForAttempt(EloquentCollection $employees, int $attempt): EloquentCollection
            {
                return $employees;
            }
        };

        $result = $service->execute();

        $this->assertTrue($result->success);
        $this->assertSame(0, $result->score);

        $distributionRun = DistributionRun::query()
            ->with('assignments')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(2, $distributionRun->assignments->firstWhere('employee_id', $employeeA->id)?->box_number);
        $this->assertSame(1, $distributionRun->assignments->firstWhere('employee_id', $employeeB->id)?->box_number);
    }

    public function test_it_restarts_employee_rotation_cycle_after_visiting_all_boxes(): void
    {
        config([
            'box_distribution.scoring.history_lookback_runs' => 10,
        ]);

        $employee = $this->createEmployee('A', 5);

        $firstRun = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 1,
            'total_productivity' => 5,
            'average_productivity' => 2.5,
            'max_box_productivity' => 5,
            'min_box_productivity' => 0,
            'productivity_difference' => 5,
            'attempts_used' => 1,
            'message' => 'Distribuicao anterior.',
            'executed_at' => now()->subDays(3),
        ]);

        $firstRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employee->id,
            'productivity_snapshot' => 5,
        ]);

        $secondRun = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 1,
            'total_productivity' => 5,
            'average_productivity' => 2.5,
            'max_box_productivity' => 5,
            'min_box_productivity' => 0,
            'productivity_difference' => 5,
            'attempts_used' => 1,
            'message' => 'Distribuicao anterior.',
            'executed_at' => now()->subDays(2),
        ]);

        $secondRun->assignments()->create([
            'box_number' => 2,
            'employee_id' => $employee->id,
            'productivity_snapshot' => 5,
        ]);

        $service = new class extends BoxDistributionService
        {
            /**
             * @return array<int, array<int, int>>
             */
            public function historicalBoxMapForTest(int $totalBoxes): array
            {
                return $this->buildHistoricalBoxMap($totalBoxes);
            }
        };

        $this->assertSame([], $service->historicalBoxMapForTest(2)[$employee->id] ?? []);

        $thirdRun = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 1,
            'total_productivity' => 5,
            'average_productivity' => 2.5,
            'max_box_productivity' => 5,
            'min_box_productivity' => 0,
            'productivity_difference' => 5,
            'attempts_used' => 1,
            'message' => 'Distribuicao anterior.',
            'executed_at' => now()->subDay(),
        ]);

        $thirdRun->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employee->id,
            'productivity_snapshot' => 5,
        ]);

        $this->assertSame([1 => 1], $service->historicalBoxMapForTest(2)[$employee->id] ?? []);
    }

    private function createEmployee(string $name, int $productivityLevel): Employee
    {
        return Employee::query()->create([
            'name' => $name,
            'productivity_level' => $productivityLevel,
        ]);
    }
}
