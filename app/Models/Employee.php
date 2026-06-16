<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model que representa um colaborador elegível para a distribuição em boxes.
 *
 * Centraliza os dados básicos do colaborador e expõe os relacionamentos usados
 * pelo histórico de distribuição e pela regra de incompatibilidades.
 */
class Employee extends Model
{
    use HasFactory;

    /**
     * @return array<int, string>
     */
    public static function productivityLevelOptions(): array
    {
        return [
            1 => 'Péssima',
            2 => 'Muito ruim',
            3 => 'Ruim',
            4 => 'Fraca',
            5 => 'Regular',
            6 => 'Satisfatória',
            7 => 'Boa',
            8 => 'Muito boa',
            9 => 'Ótima',
            10 => 'Excelente',
        ];
    }

    public static function productivityLevelLabel(?int $level): ?string
    {
        if ($level === null) {
            return null;
        }

        return static::productivityLevelOptions()[$level] ?? (string) $level;
    }

    public static function productivityLevelColor(?int $level): string
    {
        return match (true) {
            $level === null => 'gray',
            $level <= 2 => 'danger',
            $level <= 4 => 'warning',
            $level <= 6 => 'gray',
            $level <= 8 => 'info',
            default => 'success',
        };
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'productivity_level',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'productivity_level' => 'integer',
        ];
    }

    /**
     * Retorna as alocações históricas do colaborador nas execuções.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(DistributionAssignment::class);
    }

    /**
     * Retorna as incompatibilidades registradas com este colaborador na origem da dupla.
     */
    public function incompatibilities(): HasMany
    {
        return $this->hasMany(EmployeeIncompatibility::class, 'employee_id');
    }

    /**
     * Retorna as incompatibilidades em que este colaborador aparece como destino da dupla.
     */
    public function incompatibleWithMe(): HasMany
    {
        return $this->hasMany(EmployeeIncompatibility::class, 'incompatible_employee_id');
    }

    /**
     * Retorna todos os IDs incompatíveis para este colaborador (origem e destino).
     *
     * @return list<int>
     */
    public function allIncompatibleEmployeeIds(): array
    {
        /** @var Collection<int, int> $fromEmployee */
        $fromEmployee = $this->incompatibilities()->pluck('incompatible_employee_id');

        /** @var Collection<int, int> $toEmployee */
        $toEmployee = $this->incompatibleWithMe()->pluck('employee_id');

        return $fromEmployee
            ->merge($toEmployee)
            ->unique()
            ->values()
            ->map(static fn (int $id): int => (int) $id)
            ->all();
    }
}
