<?php

namespace App\Filament\Resources\EmployeeIncompatibilityResource\Pages;

use App\Filament\Resources\EmployeeIncompatibilityResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

/**
 * Página de listagem das incompatibilidades entre colaboradores.
 */
class ListEmployeeIncompatibilities extends ListRecords
{
    protected static string $resource = EmployeeIncompatibilityResource::class;

    /**
     * Define as ações exibidas no cabeçalho da listagem.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

