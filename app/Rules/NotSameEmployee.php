<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Regra de validação que impede o uso do mesmo colaborador nas duas pontas da incompatibilidade.
 *
 * A regra depende do conjunto completo de dados validados para comparar o campo
 * atual com outro atributo informado no construtor.
 */
class NotSameEmployee implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    protected array $data = [];

    /**
     * Define o campo complementar que será comparado com o atributo validado.
     */
    public function __construct(
        protected readonly string $otherField,
    ) {}

    /**
     * Recebe todos os dados em validação para permitir a comparação entre campos.
     *
     * @param array<string, mixed> $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Valida se o valor atual é diferente do colaborador informado no outro campo.
     *
     * @param Closure(string): void $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $otherValue = $this->data[$this->otherField] ?? null;

        if ($otherValue === null || $value === null) {
            return;
        }

        if ((int) $otherValue === (int) $value) {
            $fail('Um colaborador não pode ser incompatível consigo mesmo.');
        }
    }
}

