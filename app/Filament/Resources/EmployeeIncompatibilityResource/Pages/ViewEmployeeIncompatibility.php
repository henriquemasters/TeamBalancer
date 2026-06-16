<?php

namespace App\Filament\Resources\EmployeeIncompatibilityResource\Pages;

use App\Filament\Resources\EmployeeIncompatibilityResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

/**
 * Página de visualização de uma incompatibilidade entre colaboradores.
 */
class ViewEmployeeIncompatibility extends ViewRecord
{
    protected static string $resource = EmployeeIncompatibilityResource::class;

    /**
     * Define as ações exibidas no cabeçalho da visualização.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}

