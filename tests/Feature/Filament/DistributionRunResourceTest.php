<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\DistributionRunResource;
use App\Models\DistributionRun;
use App\Models\DistributionSetting;
use App\Models\Employee;
use App\Models\User;
use App\Enums\DistributionRunStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Testa o comportamento do DistributionRunResource no painel administrativo.
 */
class DistributionRunResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Retorna um usuário autenticado com acesso ao painel.
     */
    private function adminUser(): User
    {
        return User::factory()->create(['status' => 'approved']);
    }

    public function test_admin_can_access_distribution_run_list(): void
    {
        $this->actingAs($this->adminUser());

        $this->get(DistributionRunResource::getUrl('index'))->assertSuccessful();
    }

    public function test_executing_distribution_creates_run_and_assignments(): void
    {
        $this->actingAs($this->adminUser());

        DistributionSetting::query()->create([
            'total_boxes' => 2,
            'box_capacity' => 3,
            'max_attempts' => 100,
            'is_active' => true,
        ]);

        $employees = Employee::factory()->count(4)->create();

        Livewire::test(\App\Filament\Resources\DistributionRunResource\Pages\ListDistributionRuns::class)
            ->callAction('execute_distribution', [
                'selection_mode' => 'manual',
                'employee_ids' => $employees->pluck('id')->all(),
            ]);

        $this->assertDatabaseHas('distribution_runs', [
            'status' => DistributionRunStatus::Success->value,
        ]);

        $run = DistributionRun::query()->where('status', DistributionRunStatus::Success->value)->first();
        $this->assertNotNull($run);
        $this->assertSame(4, $run->assignments()->count());
    }

    public function test_executing_distribution_can_select_participants_automatically(): void
    {
        $this->actingAs($this->adminUser());

        DistributionSetting::query()->create([
            'total_boxes' => 1,
            'box_capacity' => 2,
            'max_attempts' => 100,
            'is_active' => true,
        ]);

        Employee::factory()->count(3)->create();

        Livewire::test(\App\Filament\Resources\DistributionRunResource\Pages\ListDistributionRuns::class)
            ->callAction('execute_distribution', [
                'selection_mode' => 'automatic',
            ]);

        $run = DistributionRun::query()
            ->where('status', DistributionRunStatus::Success->value)
            ->first();

        $this->assertNotNull($run);
        $this->assertSame(2, $run->assignments()->count());
    }

    public function test_executing_distribution_requires_selected_employees(): void
    {
        $this->actingAs($this->adminUser());

        Livewire::test(\App\Filament\Resources\DistributionRunResource\Pages\ListDistributionRuns::class)
            ->callAction('execute_distribution', [
                'selection_mode' => 'manual',
                'employee_ids' => [],
            ])
            ->assertHasActionErrors(['employee_ids']);

        $this->assertDatabaseCount('distribution_runs', 0);
    }

    public function test_executing_distribution_limits_selected_employees_to_total_capacity(): void
    {
        $this->actingAs($this->adminUser());

        DistributionSetting::query()->create([
            'total_boxes' => 1,
            'box_capacity' => 2,
            'max_attempts' => 100,
            'is_active' => true,
        ]);

        $employees = Employee::factory()->count(3)->create();

        Livewire::test(\App\Filament\Resources\DistributionRunResource\Pages\ListDistributionRuns::class)
            ->callAction('execute_distribution', [
                'selection_mode' => 'manual',
                'employee_ids' => $employees->pluck('id')->all(),
            ])
            ->assertHasActionErrors(['employee_ids']);

        $this->assertDatabaseCount('distribution_runs', 0);
    }

    public function test_admin_can_view_distribution_run_detail(): void
    {
        $this->actingAs($this->adminUser());

        $run = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 6,
            'total_productivity' => 48,
            'average_productivity' => 8,
            'max_box_productivity' => 16,
            'min_box_productivity' => 16,
            'productivity_difference' => 0,
            'attempts_used' => 1,
            'message' => 'Distribuição executada com sucesso.',
            'executed_at' => now(),
        ]);

        $this->get(DistributionRunResource::getUrl('view', ['record' => $run]))
            ->assertSuccessful();
    }

    public function test_history_shows_created_execution(): void
    {
        $this->actingAs($this->adminUser());

        DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 6,
            'total_productivity' => 48,
            'average_productivity' => 8,
            'max_box_productivity' => 16,
            'min_box_productivity' => 16,
            'productivity_difference' => 0,
            'attempts_used' => 3,
            'message' => null,
            'executed_at' => now(),
        ]);

        Livewire::test(\App\Filament\Resources\DistributionRunResource\Pages\ListDistributionRuns::class)
            ->assertCanSeeTableRecords(DistributionRun::all());
    }
}
