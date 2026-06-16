<?php

namespace Tests\Feature\Domain;

use App\Enums\DistributionRunStatus;
use App\Models\DistributionRun;
use App\Models\DistributionSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistributionModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_distribution_setting_current_returns_defaults_when_no_active_record_exists(): void
    {
        $current = DistributionSetting::current();

        $this->assertFalse($current->exists);
        $this->assertSame(6, $current->total_boxes);
        $this->assertSame(3, $current->box_capacity);
        $this->assertSame(500, $current->max_attempts);
        $this->assertTrue($current->is_active);
        $this->assertSame(18, $current->totalCapacity());
    }

    public function test_distribution_setting_current_returns_active_record(): void
    {
        DistributionSetting::query()->create([
            'total_boxes' => 5,
            'box_capacity' => 3,
            'max_attempts' => 200,
            'is_active' => false,
        ]);

        $active = DistributionSetting::query()->create([
            'total_boxes' => 6,
            'box_capacity' => 2,
            'max_attempts' => 300,
            'is_active' => true,
        ]);

        $current = DistributionSetting::current();

        $this->assertTrue($current->is($active));
        $this->assertSame(12, $current->totalCapacity());
    }

    public function test_distribution_run_scopes_filter_and_sort_records(): void
    {
        $oldSuccess = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 6,
            'total_productivity' => 60,
            'average_productivity' => 10,
            'max_box_productivity' => 12,
            'min_box_productivity' => 8,
            'productivity_difference' => 4,
            'attempts_used' => 20,
            'message' => null,
            'executed_at' => now()->subDay(),
        ]);

        $newSuccess = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 6,
            'total_productivity' => 66,
            'average_productivity' => 11,
            'max_box_productivity' => 12,
            'min_box_productivity' => 10,
            'productivity_difference' => 2,
            'attempts_used' => 12,
            'message' => null,
            'executed_at' => now(),
        ]);

        DistributionRun::query()->create([
            'status' => DistributionRunStatus::Failed->value,
            'total_employees' => 6,
            'total_productivity' => 66,
            'average_productivity' => 11,
            'max_box_productivity' => 12,
            'min_box_productivity' => 10,
            'productivity_difference' => 2,
            'attempts_used' => 500,
            'message' => 'Sem solução válida.',
            'executed_at' => now()->addMinute(),
        ]);

        $successfulIds = DistributionRun::query()
            ->successful()
            ->latestExecuted()
            ->pluck('id')
            ->all();

        $this->assertSame([$newSuccess->id, $oldSuccess->id], $successfulIds);
    }
}

