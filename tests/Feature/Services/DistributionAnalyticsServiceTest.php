<?php

namespace Tests\Feature\Services;

use App\Enums\DistributionRunStatus;
use App\Models\DistributionAssignment;
use App\Models\DistributionRun;
use App\Models\Employee;
use App\Services\DistributionAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistributionAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_summary_and_trend_for_period(): void
    {
        $this->createRun('2026-04-01 09:00:00', 6);
        $this->createRun('2026-04-10 09:00:00', 4);
        $this->createRun('2026-04-20 09:00:00', 2);
        $this->createRun('2026-05-01 09:00:00', 9);

        $analytics = app(DistributionAnalyticsService::class)
            ->analyze('2026-04-01', '2026-04-30');

        $this->assertSame(3, $analytics['summary']['total_runs']);
        $this->assertSame(4.0, $analytics['summary']['average_difference']);
        $this->assertSame(2, $analytics['summary']['best_difference']);
        $this->assertSame(6, $analytics['summary']['worst_difference']);
        $this->assertSame(6, $analytics['trend']['first_difference']);
        $this->assertSame(2, $analytics['trend']['last_difference']);
        $this->assertSame(-4, $analytics['trend']['variation']);
        $this->assertSame('down', $analytics['trend']['direction']);
        $this->assertCount(3, $analytics['trend']['series']);
    }

    public function test_it_returns_empty_state_for_period_without_runs(): void
    {
        $this->createRun('2026-04-01 09:00:00', 6);

        $analytics = app(DistributionAnalyticsService::class)
            ->analyze('2026-05-01', '2026-05-31');

        $this->assertSame(0, $analytics['summary']['total_runs']);
        $this->assertSame(0.0, $analytics['summary']['average_difference']);
        $this->assertNull($analytics['summary']['best_difference']);
        $this->assertNull($analytics['summary']['worst_difference']);
        $this->assertSame('empty', $analytics['trend']['direction']);
        $this->assertSame([], $analytics['trend']['series']);
        $this->assertSame([], $analytics['employees']['most_frequent']);
    }

    public function test_it_ranks_most_frequent_employees_within_period(): void
    {
        $firstRun = $this->createRun('2026-04-01 09:00:00', 3);
        $secondRun = $this->createRun('2026-04-10 09:00:00', 5);
        $outOfPeriodRun = $this->createRun('2026-05-01 09:00:00', 1);

        $ana = Employee::factory()->create(['name' => 'Ana Souza', 'productivity_level' => 8]);
        $bruno = Employee::factory()->create(['name' => 'Bruno Lima', 'productivity_level' => 6]);
        $carla = Employee::factory()->create(['name' => 'Carla Mendes', 'productivity_level' => 5]);

        $this->assign($firstRun, $ana, 1, 8);
        $this->assign($firstRun, $bruno, 2, 6);
        $this->assign($secondRun, $ana, 1, 9);
        $this->assign($secondRun, $carla, 2, 5);
        $this->assign($outOfPeriodRun, $bruno, 1, 10);

        $analytics = app(DistributionAnalyticsService::class)
            ->analyze('2026-04-01', '2026-04-30');

        $ranking = $analytics['employees']['most_frequent'];

        $this->assertCount(3, $ranking);
        $this->assertSame('Ana Souza', $ranking[0]['name']);
        $this->assertSame(2, $ranking[0]['participations']);
        $this->assertSame(100.0, $ranking[0]['participation_rate']);
        $this->assertSame(8.5, $ranking[0]['average_productivity']);
        $this->assertSame('Bruno Lima', $ranking[1]['name']);
        $this->assertSame(1, $ranking[1]['participations']);
    }

    private function createRun(string $executedAt, int $difference): DistributionRun
    {
        return DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 4,
            'total_productivity' => 28,
            'average_productivity' => 14,
            'max_box_productivity' => 14 + $difference,
            'min_box_productivity' => 14,
            'productivity_difference' => $difference,
            'attempts_used' => 1,
            'message' => 'Distribuição executada com sucesso.',
            'executed_at' => $executedAt,
        ]);
    }

    private function assign(DistributionRun $run, Employee $employee, int $boxNumber, int $productivity): void
    {
        DistributionAssignment::query()->create([
            'distribution_run_id' => $run->id,
            'box_number' => $boxNumber,
            'employee_id' => $employee->id,
            'productivity_snapshot' => $productivity,
        ]);
    }
}
