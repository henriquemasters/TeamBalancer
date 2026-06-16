<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model que representa a alocação de um colaborador em um box dentro de uma execução.
 *
 * O registro preserva o box atribuído e a produtividade considerada no momento
 * da distribuição, garantindo rastreabilidade histórica.
 */
class DistributionAssignment extends Model
{

    /**
     * @var list<string>
     */
    protected $fillable = [
        'distribution_run_id',
        'box_number',
        'employee_id',
        'productivity_snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distribution_run_id' => 'integer',
            'box_number' => 'integer',
            'employee_id' => 'integer',
            'productivity_snapshot' => 'integer',
        ];
    }

    /**
     * Retorna a execução de distribuição à qual esta alocação pertence.
     */
    public function distributionRun(): BelongsTo
    {
        return $this->belongsTo(DistributionRun::class);
    }

    /**
     * Retorna o colaborador alocado nesta posição do resultado.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

