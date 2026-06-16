<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model que representa os parâmetros configuráveis da distribuição.
 *
 * Fornece acesso à configuração ativa do sistema e um fallback para os valores
 * padrão definidos em configuração quando ainda não há registro persistido.
 */
class DistributionSetting extends Model
{

    /**
     * @var list<string>
     */
    protected $fillable = [
        'total_boxes',
        'box_capacity',
        'max_attempts',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_boxes' => 'integer',
            'box_capacity' => 'integer',
            'max_attempts' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Retorna a configuração ativa mais recente ou um fallback não persistido.
     */
    public static function current(): self
    {
        $current = static::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if ($current instanceof self) {
            return $current;
        }

        return new self([
            'total_boxes' => (int) config('box_distribution.defaults.total_boxes', 6),
            'box_capacity' => (int) config('box_distribution.defaults.box_capacity', 3),
            'max_attempts' => (int) config('box_distribution.defaults.max_attempts', 500),
            'is_active' => true,
        ]);
    }

    /**
     * Calcula a capacidade total do ambiente com base em boxes e vagas por box.
     */
    public function totalCapacity(): int
    {
        return $this->total_boxes * $this->box_capacity;
    }
}

