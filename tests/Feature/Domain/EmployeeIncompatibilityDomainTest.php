<?php

namespace Tests\Feature\Domain;

use App\Models\Employee;
use App\Models\EmployeeIncompatibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class EmployeeIncompatibilityDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_normalizes_the_pair_before_persisting(): void
    {
        $employeeA = Employee::query()->create([
            'name' => 'Colaborador A',
            'productivity_level' => 10,
        ]);

        $employeeB = Employee::query()->create([
            'name' => 'Colaborador B',
            'productivity_level' => 12,
        ]);

        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeB->id,
            'incompatible_employee_id' => $employeeA->id,
            'is_mandatory' => true,
        ]);

        $this->assertDatabaseHas('employee_incompatibilities', [
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeB->id,
        ]);
    }

    public function test_it_rejects_same_employee_ids_on_save(): void
    {
        $employee = Employee::query()->create([
            'name' => 'Colaborador Unico',
            'productivity_level' => 8,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Um colaborador não pode ser incompatível consigo mesmo.');

        EmployeeIncompatibility::query()->create([
            'employee_id' => $employee->id,
            'incompatible_employee_id' => $employee->id,
            'is_mandatory' => true,
        ]);
    }

    public function test_employee_returns_incompatible_ids_from_both_sides(): void
    {
        $employeeA = Employee::query()->create([
            'name' => 'Colaborador A',
            'productivity_level' => 10,
        ]);

        $employeeB = Employee::query()->create([
            'name' => 'Colaborador B',
            'productivity_level' => 12,
        ]);

        $employeeC = Employee::query()->create([
            'name' => 'Colaborador C',
            'productivity_level' => 7,
        ]);

        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeB->id,
            'is_mandatory' => true,
        ]);

        EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeC->id,
            'incompatible_employee_id' => $employeeA->id,
            'is_mandatory' => true,
        ]);

        $incompatibleIds = $employeeA->allIncompatibleEmployeeIds();
        sort($incompatibleIds);

        $this->assertSame([$employeeB->id, $employeeC->id], $incompatibleIds);
    }
}

