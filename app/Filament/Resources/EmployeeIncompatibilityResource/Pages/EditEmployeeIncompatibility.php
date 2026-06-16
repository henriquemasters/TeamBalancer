<?php

namespace App\Filament\Resources\EmployeeIncompatibilityResource\Pages;

use App\Filament\Resources\EmployeeIncompatibilityResource;
use App\Filament\Resources\EmployeeIncompatibilityResource\Pages\Concerns\HandlesEmployeeIncompatibilityValidation;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class EditEmployeeIncompatibility extends EditRecord
{
    use HandlesEmployeeIncompatibilityValidation;

    protected static string $resource = EmployeeIncompatibilityResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->normalizeAndValidateIncompatibilityData($data, $this->getRecord()->getKey());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, $data);
        } catch (Throwable $exception) {
            if ($this->isDuplicateIncompatibilityException($exception)) {
                $this->throwDuplicateIncompatibilityValidationException();
            }

            throw $exception;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
