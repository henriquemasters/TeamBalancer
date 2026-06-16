<?php

namespace App\Filament\Resources\DistributionSettingResource\Pages;

use App\Filament\Resources\DistributionSettingResource;
use App\Models\DistributionSetting;
use Filament\Resources\Pages\CreateRecord;

/**
 * Página de criação de configurações da distribuição automática.
 */
class CreateDistributionSetting extends CreateRecord
{
    protected static string $resource = DistributionSettingResource::class;

    /**
     * Cria uma nova configuração e garante apenas um registro ativo por vez.
     *
     * @param array<string, mixed> $data
     */
    protected function handleRecordCreation(array $data): DistributionSetting
    {
        if (($data['is_active'] ?? false) === true) {
            DistributionSetting::query()->where('is_active', true)->update(['is_active' => false]);
        }

        return DistributionSetting::query()->create($data);
    }
}

