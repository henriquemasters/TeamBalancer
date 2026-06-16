<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Testa o comportamento do EmployeeResource no painel administrativo.
 */
class EmployeeResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Retorna um usuário autenticado com acesso ao painel.
     */
    private function adminUser(): User
    {
        return User::factory()->create(['status' => 'approved']);
    }

    public function test_admin_can_access_employee_list(): void
    {
        $this->actingAs($this->adminUser());

        $this->get(EmployeeResource::getUrl('index'))->assertSuccessful();
    }

    public function test_admin_can_access_employee_create_page(): void
    {
        $this->actingAs($this->adminUser());

        $this->get(EmployeeResource::getUrl('create'))->assertSuccessful();
    }

    public function test_admin_can_create_employee_via_form(): void
    {
        $this->actingAs($this->adminUser());

        Livewire::test(EmployeeResource\Pages\CreateEmployee::class)
            ->fillForm([
                'name' => 'Novo Colaborador',
                'productivity_level' => 7,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('employees', [
            'name' => 'Novo Colaborador',
            'productivity_level' => 7,
        ]);
    }

    public function test_employee_form_validates_required_fields(): void
    {
        $this->actingAs($this->adminUser());

        Livewire::test(EmployeeResource\Pages\CreateEmployee::class)
            ->fillForm([
                'name' => '',
                'productivity_level' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['name', 'productivity_level']);
    }

    public function test_admin_can_access_employee_edit_page(): void
    {
        $this->actingAs($this->adminUser());

        $employee = Employee::factory()->create();

        $this->get(EmployeeResource::getUrl('edit', ['record' => $employee]))
            ->assertSuccessful();
    }

    public function test_admin_can_edit_employee_via_form(): void
    {
        $this->actingAs($this->adminUser());

        $employee = Employee::factory()->create([
            'name' => 'Original',
            'productivity_level' => 5,
        ]);

        Livewire::test(EmployeeResource\Pages\EditEmployee::class, ['record' => $employee->getRouteKey()])
            ->fillForm([
                'name' => 'Atualizado',
                'productivity_level' => 9,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'name' => 'Atualizado',
            'productivity_level' => 9,
        ]);
    }

    public function test_admin_can_delete_employee_via_edit_page(): void
    {
        $this->actingAs($this->adminUser());

        $employee = Employee::factory()->create();

        Livewire::test(EmployeeResource\Pages\EditEmployee::class, ['record' => $employee->getRouteKey()])
            ->callAction('delete');

        $this->assertModelMissing($employee);
    }
}

