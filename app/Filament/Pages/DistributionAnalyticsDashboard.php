<?php

namespace App\Filament\Pages;

use App\Services\DistributionAnalyticsService;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;

class DistributionAnalyticsDashboard extends Page
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Alocação de Equipes';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'distribution-analytics';

    protected static ?string $title = 'Dashboard de Distribuições';

    protected string $view = 'filament.pages.distribution-analytics-dashboard';

    public ?string $startDate = null;

    public ?string $endDate = null;

    public function mount(DistributionAnalyticsService $analyticsService): void
    {
        $period = $analyticsService->resolvePeriod();

        $this->startDate = $period['start_date']->toDateString();
        $this->endDate = $period['end_date']->toDateString();
    }

    public function applyFilters(): void
    {
        $this->validate([
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after_or_equal:startDate'],
        ], [
            'endDate.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getAnalytics(): array
    {
        try {
            return app(DistributionAnalyticsService::class)->analyze($this->startDate, $this->endDate);
        } catch (\Throwable) {
            return app(DistributionAnalyticsService::class)->analyze();
        }
    }

    /**
     * @param  list<array{difference: int}>  $series
     */
    public function chartPoints(array $series): string
    {
        $count = count($series);

        if ($count === 0) {
            return '';
        }

        $maxDifference = max(array_map(static fn (array $point): int => $point['difference'], $series));
        $maxDifference = max($maxDifference, 1);

        return collect($series)
            ->map(function (array $point, int $index) use ($count, $maxDifference): string {
                $x = $count === 1 ? 50 : ($index / ($count - 1)) * 100;
                $y = 42 - (($point['difference'] / $maxDifference) * 34);

                return number_format($x, 2, '.', '').','.number_format($y, 2, '.', '');
            })
            ->implode(' ');
    }
}
