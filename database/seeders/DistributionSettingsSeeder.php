<?php

namespace Database\Seeders;

use App\Models\DistributionSetting;
use Illuminate\Database\Seeder;

/**
 * Seeder que cria a configuração padrão ativa para o módulo de distribuição.
 */
class DistributionSettingsSeeder extends Seeder
{
    /**
     * Garante que exista ao menos uma configuração ativa para a distribuição.
     */
    public function run(): void
    {
        if (DistributionSetting::query()->where('is_active', true)->exists()) {
            $this->command->info('Já existe uma configuração ativa. Nada a fazer.');

            return;
        }

        DistributionSetting::create([
            'total_boxes' => 6,
            'box_capacity' => 3,
            'max_attempts' => 500,
            'is_active' => true,
        ]);

        $this->command->info('Configuração padrão de distribuição criada: 6 boxes × 3 vagas × 500 tentativas.');
    }
}

