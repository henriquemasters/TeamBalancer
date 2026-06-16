<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\EmployeeIncompatibilityResource;
use App\Models\Employee;
use App\Models\EmployeeIncompatibility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Testa o comportamento do EmployeeIncompatibilityResource no painel administrativo.
 */
class EmployeeIncompatibilityResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Retorna um usuário autenticado com acesso ao painel.
     */
    private function adminUser(): User
    {
        return User::factory()->create(['status' => 'approved']);
    }

    public function test_admin_can_access_incompatibility_list(): void
    {
        $this->actingAs($this->adminUser());

        $this->get(EmployeeIncompatibilityResource::getUrl('index'))->assertSuccessful();
    }

    public function test_admin_can_create_incompatibility(): void
    {
        $this->actingAs($this->adminUser());

        $employeeA = Employee::factory()->create();
        $employeeB = Employee::factory()->create();

        Livewire::test(EmployeeIncompatibilityResource\Pages\CreateEmployeeIncompatibility::class)
            ->fillForm([
                'employee_id' => $employeeA->id,
                'incompatible_employee_id' => $employeeB->id,
                'is_mandatory' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('employee_incompatibilities', [
            'employee_id' => min($employeeA->id, $employeeB->id),
            'incompatible_employee_id' => max($employeeA->id, $employeeB->id),
        ]);
    }

    public function test_system_rejects_same_employee_incompatibility(): void
    {
        $this->actingAs($this->adminUser());

        $employee = Employee::factory()->create();

        try {
            Livewire::test(EmployeeIncompatibilityResource\Pages\CreateEmployeeIncompatibility::class)
                ->fillForm([
                    'employee_id' => $employee->id,
                    'incompatible_employee_id' => $employee->id,
                    'is_mandatory' => true,
                ])
                ->call('create');
        } catch (\Throwable) {
            // A exceção do domínio é lançada pelo modelo quando a rule não intercepta no contexto Livewire.
        }

        $this->assertDatabaseEmpty('employee_incompatibilities');
    }

    public function test_system_rejects_reversed_duplicate_incompatibility(): void
    {
        $this->actingAs($this->adminUser());

        $employeeA = Employee::factory()->create();
        $employeeB = Employee::factory()->create();

        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeB->id,
            'is_mandatory' => true,
        ]);

        try {
            Livewire::test(EmployeeIncompatibilityResource\Pages\CreateEmployeeIncompatibility::class)
                ->fillForm([
                    'employee_id' => $employeeB->id,
                    'incompatible_employee_id' => $employeeA->id,
                    'is_mandatory' => true,
                ])
                ->call('create');
        } catch (\Throwable) {
            // A unicidade de BD impede o registro duplicado quando a rule não intercepta no contexto Livewire.
        }

        $this->assertDatabaseCount('employee_incompatibilities', 1);
    }
}

