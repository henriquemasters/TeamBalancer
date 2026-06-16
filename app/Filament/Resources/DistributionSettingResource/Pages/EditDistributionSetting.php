<?php

namespace App\Filament\Resources\DistributionSettingResource\Pages;

use App\Filament\Resources\DistributionSettingResource;
use App\Models\DistributionSetting;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

/**
 * Página de edição dos parâmetros da distribuição.
 */
class EditDistributionSetting extends EditRecord
{
    protected static string $resource = DistributionSettingResource::class;

    /**
     * Define as ações exibidas no cabeçalho da edição.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Atualiza a configuração e mantém a unicidade da configuração ativa.
     *
     * @param array<string, mixed> $data
     */
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        if (($data['is_active'] ?? false) === true) {
            DistributionSetting::query()
                ->whereKeyNot($record->getKey())
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        $record->update($data);

        return $record;
    }
}

