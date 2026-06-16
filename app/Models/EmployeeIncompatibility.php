<?php

namespace App\Models;

use App\ValueObjects\IncompatibilityPair;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model que representa uma dupla incompatível entre colaboradores.
 *
 * A persistência é sempre normalizada para evitar duplicidade lógica entre
 * pares invertidos, como A-B e B-A.
 */
class EmployeeIncompatibility extends Model
{

    /**
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'incompatible_employee_id',
        'reason',
        'is_mandatory',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employee_id' => 'integer',
            'incompatible_employee_id' => 'integer',
            'is_mandatory' => 'boolean',
        ];
    }

    /**
     * Registra eventos do model para garantir a normalização do par antes de salvar.
     */
    protected static function booted(): void
    {
        static::saving(function (self $incompatibility): void {
            $pair = IncompatibilityPair::fromIds(
                (int) $incompatibility->employee_id,
                (int) $incompatibility->incompatible_employee_id,
            );

            $incompatibility->employee_id = $pair->employeeId;
            $incompatibility->incompatible_employee_id = $pair->incompatibleEmployeeId;
        });
    }

    /**
     * Retorna o colaborador principal da dupla incompatível.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Retorna o colaborador incompatível associado à dupla.
     */
    public function incompatibleEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'incompatible_employee_id');
    }
}

