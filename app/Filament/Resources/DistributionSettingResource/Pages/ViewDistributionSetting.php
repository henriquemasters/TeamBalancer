<?php

namespace App\Filament\Resources\DistributionSettingResource\Pages;

use App\Filament\Resources\DistributionSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

/**
 * Página de visualização de uma configuração de distribuição.
 */
class ViewDistributionSetting extends ViewRecord
{
    protected static string $resource = DistributionSettingResource::class;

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

