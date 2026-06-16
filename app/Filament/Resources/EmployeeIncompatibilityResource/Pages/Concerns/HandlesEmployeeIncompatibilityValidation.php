<?php

namespace App\Filament\Resources\EmployeeIncompatibilityResource\Pages\Concerns;

use App\Models\EmployeeIncompatibility;
use App\ValueObjects\IncompatibilityPair;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Throwable;

trait HandlesEmployeeIncompatibilityValidation
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeAndValidateIncompatibilityData(array $data, ?int $ignoreId = null): array
    {
        if (! isset($data['employee_id'], $data['incompatible_employee_id'])) {
            return $data;
        }

        if ((int) $data['employee_id'] === (int) $data['incompatible_employee_id']) {
            throw ValidationException::withMessages([
                'data.incompatible_employee_id' => 'Selecione dois colaboradores diferentes.',
            ]);
        }

        [$employeeId, $incompatibleEmployeeId] = IncompatibilityPair::normalize(
            (int) $data['employee_id'],
            (int) $data['incompatible_employee_id'],
        );

        $exists = EmployeeIncompatibility::query()
            ->where('employee_id', $employeeId)
            ->where('incompatible_employee_id', $incompatibleEmployeeId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            $this->throwDuplicateIncompatibilityValidationException();
        }

        $data['employee_id'] = $employeeId;
        $data['incompatible_employee_id'] = $incompatibleEmployeeId;

        return $data;
    }

    protected function throwDuplicateIncompatibilityValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.incompatible_employee_id' => 'Esta incompatibilidade ja esta cadastrada.',
        ]);
    }

    protected function isDuplicateIncompatibilityException(Throwable $exception): bool
    {
        return $exception instanceof UniqueConstraintViolationException
            && str_contains($exception->getMessage(), 'emp_incompatibilities_pair_unique');
    }
}
