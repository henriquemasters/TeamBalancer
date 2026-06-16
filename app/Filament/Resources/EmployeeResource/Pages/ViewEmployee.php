<?php

namespace App\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Resources\EmployeeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

/**
 * Página de visualização de um colaborador.
 */
class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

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

