<?php

namespace App\Filament\Resources\DistributionRunResource\Pages;

use App\Filament\Resources\DistributionRunResource;
use App\Models\DistributionAssignment;
use App\Models\DistributionRun;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Página de visualização detalhada de uma execução de distribuição.
 */
class ViewDistributionRun extends ViewRecord
{
    protected static string $resource = DistributionRunResource::class;

    protected string $view = 'filament.resources.distribution-run-resource.pages.view-distribution-run';

    /**
     * Monta os dados consumidos pela view customizada da execução.
     *
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        /** @var DistributionRun $distributionRun */
        $distributionRun = $this->getRecord()->load(['assignments.employee']);

        $assignmentsByBox = $distributionRun->assignments
            ->sortBy([
                ['box_number', 'asc'],
                ['productivity_snapshot', 'desc'],
            ])
            ->groupBy('box_number');

        $boxSummaries = $assignmentsByBox
            ->map(function ($assignments, int|string $boxNumber) use ($distributionRun): array {
                $totalProductivity = (int) $assignments->sum('productivity_snapshot');
                $employeeCount = $assignments->count();

                return [
                    'number' => (int) $boxNumber,
                    'assignments' => $assignments,
                    'employeeCount' => $employeeCount,
                    'totalProductivity' => $totalProductivity,
                    'averageProductivity' => $employeeCount > 0 ? $totalProductivity / $employeeCount : 0,
                    'isHighest' => $totalProductivity === (int) $distributionRun->max_box_productivity,
                    'isLowest' => $totalProductivity === (int) $distributionRun->min_box_productivity,
                ];
            })
            ->values();

        $productivityDifference = (int) $distributionRun->productivity_difference;
        $balanceScaleMaximum = 6;
        $balanceStatus = match (true) {
            $productivityDifference <= 2 => 'balanced',
            $productivityDifference <= 5 => 'attention',
            default => 'review',
        };

        return [
            'distributionRun' => $distributionRun,
            'boxSummaries' => $boxSummaries,
            'boxCount' => $boxSummaries->count(),
            'justification' => $this->buildDistributionJustification($distributionRun, $boxSummaries),
            'aiStatus' => $this->aiJustificationStatus($distributionRun),
            'balanceStatus' => $balanceStatus,
            'balanceScaleMaximum' => $balanceScaleMaximum,
            'balanceScalePercent' => min(100, ($productivityDifference / $balanceScaleMaximum) * 100),
            'balanceLabel' => match ($balanceStatus) {
                'balanced' => 'Equilibrada',
                'attention' => 'Requer atencao',
                default => 'Revisar distribuicao',
            },
            'statusLabel' => $distributionRun->status === 'success' ? 'Sucesso' : 'Falha',
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $boxSummaries
     * @return array{title: string, label?: string, tone?: string, body: string, items: list<string>}
     */
    private function buildDistributionJustification(DistributionRun $distributionRun, $boxSummaries): array
    {
        if ($distributionRun->status !== 'success' || $distributionRun->assignments->isEmpty()) {
            return [
                'title' => 'Por que esta execução não gerou uma distribuição?',
                'label' => 'Execução sem alocação',
                'tone' => 'review',
                'body' => filled($distributionRun->message)
                    ? $distributionRun->message
                    : 'A execução foi registrada sem alocações nos boxes.',
                'items' => [],
            ];
        }

        $aiJustification = $this->aiDistributionJustification($distributionRun);

        if ($aiJustification !== null) {
            return $aiJustification;
        }

        $message = mb_strtolower((string) $distributionRun->message);
        $isAutomatic = str_contains($message, 'autom');
        $maxEmployeesPerBox = (int) $boxSummaries->max('employeeCount');
        $lookbackRuns = max((int) config('box_distribution.scoring.history_lookback_runs', 10), 0);
        $participationStats = $this->recentParticipationStats($distributionRun, $lookbackRuns);
        $productivityDifference = (int) $distributionRun->productivity_difference;
        $participationSpread = $participationStats === null
            ? null
            : $participationStats['max'] - $participationStats['min'];
        $decisionLabel = match (true) {
            $productivityDifference <= 2 => 'Equilíbrio priorizado',
            $productivityDifference <= 5 => 'Equilíbrio com rotatividade',
            default => 'Rotatividade com atenção ao equilíbrio',
        };
        $decisionTone = match (true) {
            $productivityDifference <= 2 => 'balanced',
            $productivityDifference <= 5 => 'attention',
            default => 'review',
        };

        $items = [
            sprintf(
                'Equilíbrio: o maior box ficou com %d pontos e o menor com %d, gerando diferença de %d.',
                (int) $distributionRun->max_box_productivity,
                (int) $distributionRun->min_box_productivity,
                $productivityDifference,
            ),
            sprintf('Capacidade: nenhum box passou de %d colaborador(es) nesta execução.', $maxEmployeesPerBox),
            'Incompatibilidades cadastradas foram tratadas como regra obrigatória durante a busca.',
            sprintf('Busca: o sistema usou %d tentativa(s) e manteve a melhor opção encontrada dentro dos critérios ativos.', (int) $distributionRun->attempts_used),
        ];

        if ($isAutomatic) {
            if ($participationStats !== null) {
                $items[] = sprintf(
                    'Rotatividade: antes desta execução, os colaboradores escolhidos tinham entre %d e %d participação(ões) nas últimas %d distribuição(ões), com média de %.1f.',
                    $participationStats['min'],
                    $participationStats['max'],
                    $lookbackRuns,
                    $participationStats['average'],
                );

                $items[] = $participationSpread <= 1
                    ? 'Leitura da rotatividade: os escolhidos estavam com participação recente bem próxima.'
                    : sprintf('Leitura da rotatividade: havia diferença de até %d participação(ões) recentes entre os escolhidos.', $participationSpread);
            }

            return [
                'title' => 'Por que o sistema escolheu esta distribuição?',
                'body' => 'A escolha automática procura manter os boxes equilibrados. Quando existem opções parecidas em produtividade, ela favorece colaboradores que participaram menos recentemente, sem ultrapassar a faixa aceitável de equilíbrio calculada no momento.',
                'label' => $decisionLabel,
                'tone' => $decisionTone,
                'body' => $this->automaticJustificationBody($productivityDifference, $participationSpread),
                'items' => $items,
            ];
        }

        return [
            'title' => 'Por que esta distribuição ficou assim?',
            'body' => 'Esta execução usou os participantes selecionados manualmente. A partir dessa lista, o sistema buscou organizar os colaboradores nos boxes respeitando capacidade, incompatibilidades e equilíbrio de produtividade.',
            'items' => $items,
        ];
    }

    private function automaticJustificationBody(int $productivityDifference, ?int $participationSpread): string
    {
        if ($productivityDifference <= 2) {
            return 'Esta execução ficou muito equilibrada em produtividade. A rotatividade também foi considerada, mas não precisou piorar o equilíbrio dos boxes.';
        }

        if ($productivityDifference <= 5) {
            return 'Esta execução manteve a produtividade em uma faixa aceitável e, dentro das opções próximas, favoreceu a rotatividade de participação.';
        }

        if ($participationSpread !== null && $participationSpread > 1) {
            return 'Esta execução aceitou uma diferença maior de produtividade para ajudar a corrigir a rotatividade recente. O resultado continua respeitando capacidade e incompatibilidades, mas merece atenção pelo equilíbrio.';
        }

        return 'Esta execução ficou acima da faixa ideal de equilíbrio. O sistema manteve as regras obrigatórias e a lógica de rotatividade, mas este resultado merece acompanhamento.';
    }

    /**
     * @return array{title: string, label: string, tone: string, body: string, items: list<string>}|null
     */
    private function aiDistributionJustification(DistributionRun $distributionRun): ?array
    {
        if (
            blank($distributionRun->ai_justification_headline)
            || blank($distributionRun->ai_justification_summary)
            || ! is_array($distributionRun->ai_justification_details)
        ) {
            return null;
        }

        return [
            'title' => 'Justificativa da distribuição',
            'label' => (string) $distributionRun->ai_justification_headline,
            'tone' => in_array($distributionRun->ai_justification_level, ['balanced', 'attention', 'review'], true)
                ? (string) $distributionRun->ai_justification_level
                : 'attention',
            'body' => (string) $distributionRun->ai_justification_summary,
            'items' => array_values(array_filter(array_map(
                static fn (mixed $detail): string => trim((string) $detail),
                $distributionRun->ai_justification_details,
            ))),
        ];
    }

    /**
     * @return array{label: string, tone: string, body: string, visible: bool}
     */
    private function aiJustificationStatus(DistributionRun $distributionRun): array
    {
        if ($distributionRun->status !== 'success') {
            return [
                'label' => 'IA nao aplicada',
                'tone' => 'gray',
                'body' => 'A justificativa por IA so e gerada para distribuicoes concluidas com sucesso.',
                'visible' => false,
            ];
        }

        return match ((string) $distributionRun->ai_justification_status) {
            'completed' => [
                'label' => '',
                'tone' => 'balanced',
                'body' => '',
                'visible' => false,
            ],
            'processing' => [
                'label' => 'IA processando',
                'tone' => 'attention',
                'body' => 'A execucao foi salva e a justificativa da IA ainda esta em processamento.',
                'visible' => true,
            ],
            'queued' => [
                'label' => 'IA na fila',
                'tone' => 'attention',
                'body' => 'A execucao foi salva e a geracao da justificativa da IA foi enfileirada.',
                'visible' => true,
            ],
            'failed' => [
                'label' => '',
                'tone' => 'review',
                'body' => '',
                'visible' => false,
            ],
            'disabled' => [
                'label' => '',
                'tone' => 'gray',
                'body' => '',
                'visible' => false,
            ],
            default => [
                'label' => '',
                'tone' => 'gray',
                'body' => '',
                'visible' => false,
            ],
        };
    }

    /**
     * @return array{min: int, max: int, average: float}|null
     */
    private function recentParticipationStats(DistributionRun $distributionRun, int $lookbackRuns): ?array
    {
        if ($lookbackRuns === 0) {
            return null;
        }

        $employeeIds = $distributionRun->assignments
            ->pluck('employee_id')
            ->map(static fn (int $employeeId): int => (int) $employeeId)
            ->values();

        if ($employeeIds->isEmpty()) {
            return null;
        }

        $previousRunIds = DistributionRun::query()
            ->successful()
            ->where('id', '<>', $distributionRun->id)
            ->where(function ($query) use ($distributionRun): void {
                $query
                    ->where('executed_at', '<', $distributionRun->executed_at)
                    ->orWhere(function ($query) use ($distributionRun): void {
                        $query
                            ->where('executed_at', $distributionRun->executed_at)
                            ->where('id', '<', $distributionRun->id);
                    });
            })
            ->latestExecuted()
            ->limit($lookbackRuns)
            ->pluck('id');

        if ($previousRunIds->isEmpty()) {
            return [
                'min' => 0,
                'max' => 0,
                'average' => 0.0,
            ];
        }

        $participationCounts = DistributionAssignment::query()
            ->whereIn('distribution_run_id', $previousRunIds)
            ->whereIn('employee_id', $employeeIds)
            ->select('employee_id', DB::raw('count(*) as participation_count'))
            ->groupBy('employee_id')
            ->pluck('participation_count', 'employee_id');

        $counts = $employeeIds
            ->map(static fn (int $employeeId): int => (int) ($participationCounts[$employeeId] ?? 0));

        return [
            'min' => (int) $counts->min(),
            'max' => (int) $counts->max(),
            'average' => round((float) $counts->average(), 1),
        ];
    }
}
