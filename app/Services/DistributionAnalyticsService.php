<?php

namespace App\Services;

use App\Models\DistributionAssignment;
use App\Models\DistributionRun;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DistributionAnalyticsService
{
    /**
     * @return array{
     *     period: array{start_date: CarbonImmutable, end_date: CarbonImmutable},
     *     summary: array{total_runs: int, average_difference: float, best_difference: int|null, worst_difference: int|null},
     *     trend: array{first_difference: int|null, last_difference: int|null, variation: int|null, direction: string, series: list<array{id: int, label: string, executed_at: CarbonInterface|null, difference: int}>},
     *     employees: array{most_frequent: list<array{employee_id: int, name: string, participations: int, participation_rate: float, last_participation: CarbonInterface|null, average_productivity: float}>}
     * }
     */
    public function analyze(CarbonInterface|string|null $startDate = null, CarbonInterface|string|null $endDate = null): array
    {
        $period = $this->resolvePeriod($startDate, $endDate);
        $runs = $this->runsForPeriod($period['start_date'], $period['end_date']);

        return [
            'period' => $period,
            'summary' => $this->buildSummary($runs),
            'trend' => $this->buildTrend($runs),
            'employees' => [
                'most_frequent' => $this->buildMostFrequentEmployees($period['start_date'], $period['end_date'], $runs->count()),
            ],
        ];
    }

    /**
     * @return array{start_date: CarbonImmutable, end_date: CarbonImmutable}
     */
    public function resolvePeriod(CarbonInterface|string|null $startDate = null, CarbonInterface|string|null $endDate = null): array
    {
        $end = $this->normalizeDate($endDate)?->endOfDay() ?? CarbonImmutable::now()->endOfDay();
        $start = $this->normalizeDate($startDate)?->startOfDay() ?? $end->subDays(29)->startOfDay();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        return [
            'start_date' => $start,
            'end_date' => $end,
        ];
    }

    private function normalizeDate(CarbonInterface|string|null $date): ?CarbonImmutable
    {
        if ($date === null || $date === '') {
            return null;
        }

        if ($date instanceof CarbonInterface) {
            return CarbonImmutable::instance($date);
        }

        return CarbonImmutable::parse($date);
    }

    /**
     * @return Collection<int, DistributionRun>
     */
    private function runsForPeriod(CarbonInterface $startDate, CarbonInterface $endDate): Collection
    {
        return DistributionRun::query()
            ->whereBetween('executed_at', [$startDate, $endDate])
            ->orderBy('executed_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, DistributionRun>  $runs
     * @return array{total_runs: int, average_difference: float, best_difference: int|null, worst_difference: int|null}
     */
    private function buildSummary(Collection $runs): array
    {
        return [
            'total_runs' => $runs->count(),
            'average_difference' => round((float) $runs->avg('productivity_difference'), 2),
            'best_difference' => $runs->isEmpty() ? null : (int) $runs->min('productivity_difference'),
            'worst_difference' => $runs->isEmpty() ? null : (int) $runs->max('productivity_difference'),
        ];
    }

    /**
     * @param  Collection<int, DistributionRun>  $runs
     * @return array{first_difference: int|null, last_difference: int|null, variation: int|null, direction: string, series: list<array{id: int, label: string, executed_at: CarbonInterface|null, difference: int}>}
     */
    private function buildTrend(Collection $runs): array
    {
        $firstDifference = $runs->isEmpty() ? null : (int) $runs->first()->productivity_difference;
        $lastDifference = $runs->isEmpty() ? null : (int) $runs->last()->productivity_difference;
        $variation = ($firstDifference === null || $lastDifference === null) ? null : $lastDifference - $firstDifference;

        return [
            'first_difference' => $firstDifference,
            'last_difference' => $lastDifference,
            'variation' => $variation,
            'direction' => $this->trendDirection($variation),
            'series' => $runs
                ->map(fn (DistributionRun $run): array => [
                    'id' => (int) $run->id,
                    'label' => $run->executed_at?->format('d/m') ?? "#{$run->id}",
                    'executed_at' => $run->executed_at,
                    'difference' => (int) $run->productivity_difference,
                ])
                ->values()
                ->all(),
        ];
    }

    private function trendDirection(?int $variation): string
    {
        return match (true) {
            $variation === null => 'empty',
            $variation < 0 => 'down',
            $variation > 0 => 'up',
            default => 'stable',
        };
    }

    /**
     * @return list<array{employee_id: int, name: string, participations: int, participation_rate: float, last_participation: CarbonInterface|null, average_productivity: float}>
     */
    private function buildMostFrequentEmployees(CarbonInterface $startDate, CarbonInterface $endDate, int $totalRuns): array
    {
        if ($totalRuns === 0) {
            return [];
        }

        return DistributionAssignment::query()
            ->join('distribution_runs', 'distribution_assignments.distribution_run_id', '=', 'distribution_runs.id')
            ->join('employees', 'distribution_assignments.employee_id', '=', 'employees.id')
            ->whereBetween('distribution_runs.executed_at', [$startDate, $endDate])
            ->select([
                'employees.id as employee_id',
                'employees.name',
                DB::raw('COUNT(*) as participations'),
                DB::raw('MAX(distribution_runs.executed_at) as last_participation'),
                DB::raw('AVG(distribution_assignments.productivity_snapshot) as average_productivity'),
            ])
            ->groupBy('employees.id', 'employees.name')
            ->orderByDesc('participations')
            ->orderBy('employees.name')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'employee_id' => (int) $row->employee_id,
                'name' => (string) $row->name,
                'participations' => (int) $row->participations,
                'participation_rate' => round(((int) $row->participations / $totalRuns) * 100, 1),
                'last_participation' => $row->last_participation ? CarbonImmutable::parse($row->last_participation) : null,
                'average_productivity' => round((float) $row->average_productivity, 2),
            ])
            ->values()
            ->all();
    }
}
