<?php

namespace App\Filament\Resources\EmployeeIncompatibilityResource\Pages;

use App\Filament\Resources\EmployeeIncompatibilityResource;
use App\Filament\Resources\EmployeeIncompatibilityResource\Pages\Concerns\HandlesEmployeeIncompatibilityValidation;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class CreateEmployeeIncompatibility extends CreateRecord
{
    use HandlesEmployeeIncompatibilityValidation;

    protected static string $resource = EmployeeIncompatibilityResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->normalizeAndValidateIncompatibilityData($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (Throwable $exception) {
            if ($this->isDuplicateIncompatibilityException($exception)) {
                $this->throwDuplicateIncompatibilityValidationException();
            }

            throw $exception;
        }
    }
}
