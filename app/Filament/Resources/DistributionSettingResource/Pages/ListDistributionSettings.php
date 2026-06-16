<?php

namespace App\Filament\Resources\DistributionSettingResource\Pages;

use App\Filament\Resources\DistributionSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

/**
 * Página de listagem das configurações de parâmetros da distribuição.
 */
class ListDistributionSettings extends ListRecords
{
    protected static string $resource = DistributionSettingResource::class;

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

