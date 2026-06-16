<?php

namespace Tests\Feature\Domain;

use App\Models\Employee;
use App\Models\EmployeeIncompatibility;
use App\Rules\NotSameEmployee;
use App\Rules\UniqueIncompatibilityPair;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IncompatibilityRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_same_employee_rule_blocks_equal_ids(): void
    {
        $validator = Validator::make([
            'employee_id' => 10,
            'incompatible_employee_id' => 10,
        ], [
            'incompatible_employee_id' => [new NotSameEmployee('employee_id')],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertSame('Um colaborador não pode ser incompatível consigo mesmo.', $validator->errors()->first('incompatible_employee_id'));
    }

    public function test_unique_incompatibility_pair_rule_blocks_reversed_duplicate(): void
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
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeB->id,
            'is_mandatory' => true,
        ]);

        $validator = Validator::make([
            'employee_id' => $employeeB->id,
            'incompatible_employee_id' => $employeeA->id,
        ], [
            'incompatible_employee_id' => [new UniqueIncompatibilityPair()],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertSame('Esta incompatibilidade já está cadastrada.', $validator->errors()->first('incompatible_employee_id'));
    }

    public function test_unique_incompatibility_pair_rule_ignores_current_record_on_update(): void
    {
        $employeeA = Employee::query()->create([
            'name' => 'Colaborador A',
            'productivity_level' => 10,
        ]);

        $employeeB = Employee::query()->create([
            'name' => 'Colaborador B',
            'productivity_level' => 12,
        ]);

        $record = EmployeeIncompatibility::query()->create([
            'employee_id' => $employeeA->id,
            'incompatible_employee_id' => $employeeB->id,
            'is_mandatory' => true,
        ]);

        $validator = Validator::make([
            'employee_id' => $employeeB->id,
            'incompatible_employee_id' => $employeeA->id,
        ], [
            'incompatible_employee_id' => [new UniqueIncompatibilityPair(ignoreId: $record->id)],
        ]);

        $this->assertFalse($validator->fails());
    }
}

