<?php

namespace App\Models;

use App\Enums\DistributionRunStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model que representa uma execução do algoritmo de distribuição.
 *
 * Armazena métricas consolidadas, status final da execução e o vínculo com as
 * alocações gravadas no histórico.
 */
class DistributionRun extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'status',
        'total_employees',
        'total_productivity',
        'average_productivity',
        'max_box_productivity',
        'min_box_productivity',
        'productivity_difference',
        'attempts_used',
        'message',
        'distribution_mode',
        'solver_driver',
        'solver_status',
        'solver_used_fallback',
        'candidate_groups_tested',
        'execution_duration_ms',
        'solver_duration_ms',
        'stopped_by_time_budget',
        'solver_diagnostics',
        'ai_justification_headline',
        'ai_justification_summary',
        'ai_justification_details',
        'ai_justification_level',
        'ai_justification_generated_at',
        'ai_justification_status',
        'ai_justification_error',
        'executed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_employees' => 'integer',
            'total_productivity' => 'integer',
            'average_productivity' => 'decimal:2',
            'max_box_productivity' => 'integer',
            'min_box_productivity' => 'integer',
            'productivity_difference' => 'integer',
            'attempts_used' => 'integer',
            'solver_used_fallback' => 'boolean',
            'candidate_groups_tested' => 'integer',
            'execution_duration_ms' => 'integer',
            'solver_duration_ms' => 'integer',
            'stopped_by_time_budget' => 'boolean',
            'solver_diagnostics' => 'array',
            'ai_justification_details' => 'array',
            'ai_justification_generated_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    /**
     * Retorna as alocações salvas para esta execução.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(DistributionAssignment::class);
    }

    /**
     * Restringe a consulta às execuções concluídas com sucesso.
     */
    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', DistributionRunStatus::Success->value);
    }

    /**
     * Ordena as execuções pela data de execução mais recente.
     */
    public function scopeLatestExecuted(Builder $query): Builder
    {
        return $query->orderByDesc('executed_at');
    }
}
