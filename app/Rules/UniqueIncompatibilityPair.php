<?php

namespace App\Rules;

use App\Models\EmployeeIncompatibility;
use App\ValueObjects\IncompatibilityPair;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Regra de validação que impede duplicidade de incompatibilidades, inclusive invertidas.
 *
 * A validação normaliza a dupla antes da consulta para tratar A-B e B-A como o
 * mesmo registro lógico, com suporte opcional para ignorar o registro atual em edições.
 */
class UniqueIncompatibilityPair implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    protected array $data = [];

    /**
     * Define os campos que compõem a dupla incompatível e um registro opcional a ignorar.
     */
    public function __construct(
        protected readonly string $firstField = 'employee_id',
        protected readonly string $secondField = 'incompatible_employee_id',
        protected readonly ?int $ignoreId = null,
    ) {}

    /**
     * Recebe todos os dados em validação para permitir leitura dos dois campos da dupla.
     *
     * @param array<string, mixed> $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Valida se a dupla normalizada já não existe na base, respeitando o ignoreId quando informado.
     *
     * @param Closure(string): void $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $firstValue = $this->data[$this->firstField] ?? null;
        $secondValue = $this->data[$this->secondField] ?? null;

        if ($firstValue === null || $secondValue === null) {
            return;
        }

        if ((int) $firstValue === (int) $secondValue) {
            return;
        }

        [$employeeId, $incompatibleEmployeeId] = IncompatibilityPair::normalize((int) $firstValue, (int) $secondValue);

        $exists = EmployeeIncompatibility::query()
            ->where('employee_id', $employeeId)
            ->where('incompatible_employee_id', $incompatibleEmployeeId)
            ->when($this->ignoreId !== null, fn ($query) => $query->whereKeyNot($this->ignoreId))
            ->exists();

        if ($exists) {
            $fail('Esta incompatibilidade já está cadastrada.');
        }
    }
}

