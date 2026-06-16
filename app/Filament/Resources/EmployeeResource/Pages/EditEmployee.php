<?php

namespace App\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Resources\EmployeeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

/**
 * Página de edição de colaboradores.
 */
class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    /**
     * Define as ações exibidas no cabeçalho da edição.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

