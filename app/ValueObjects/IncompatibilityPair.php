<?php

namespace App\ValueObjects;

use InvalidArgumentException;

/**
 * Representa uma dupla incompatível de colaboradores de forma imutável.
 *
 * A instância sempre mantém os IDs em ordem normalizada, com o menor valor em
 * `employeeId` e o maior em `incompatibleEmployeeId`, evitando duplicidade
 * lógica entre pares como A-B e B-A.
 */
final readonly class IncompatibilityPair
{
    /**
     * Menor ID da dupla incompatível após normalização.
     */
    public int $employeeId;

    /**
     * Maior ID da dupla incompatível após normalização.
     */
    public int $incompatibleEmployeeId;

    /**
     * Cria uma dupla incompatível válida e normalizada.
     *
     * @throws InvalidArgumentException Quando os IDs são iguais ou menores que zero.
     */
    public function __construct(int $firstEmployeeId, int $secondEmployeeId)
    {
        if ($firstEmployeeId < 1 || $secondEmployeeId < 1) {
            throw new InvalidArgumentException('Os IDs dos colaboradores devem ser maiores que zero.');
        }

        if ($firstEmployeeId === $secondEmployeeId) {
            throw new InvalidArgumentException('Um colaborador não pode ser incompatível consigo mesmo.');
        }

        [$this->employeeId, $this->incompatibleEmployeeId] = self::normalize($firstEmployeeId, $secondEmployeeId);
    }

    /**
     * Cria a dupla a partir de dois IDs, aplicando as mesmas regras do construtor.
     */
    public static function fromIds(int $firstEmployeeId, int $secondEmployeeId): self
    {
        return new self($firstEmployeeId, $secondEmployeeId);
    }

    /**
     * Converte a dupla normalizada para o formato esperado na persistência.
     *
     * @return array{employee_id: int, incompatible_employee_id: int}
     */
    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'incompatible_employee_id' => $this->incompatibleEmployeeId,
        ];
    }

    /**
     * Verifica se os IDs informados representam a mesma dupla, independentemente da ordem.
     */
    public function matches(int $firstEmployeeId, int $secondEmployeeId): bool
    {
        [$employeeId, $incompatibleEmployeeId] = self::normalize($firstEmployeeId, $secondEmployeeId);

        return $this->employeeId === $employeeId
            && $this->incompatibleEmployeeId === $incompatibleEmployeeId;
    }

    /**
     * Informa se o colaborador pertence à dupla incompatível atual.
     */
    public function contains(int $employeeId): bool
    {
        return $this->employeeId === $employeeId
            || $this->incompatibleEmployeeId === $employeeId;
    }

    /**
     * Ordena dois IDs em ordem crescente para formar uma dupla canônica.
     *
     * @return array{0: int, 1: int}
     */
    public static function normalize(int $firstEmployeeId, int $secondEmployeeId): array
    {
        return $firstEmployeeId < $secondEmployeeId
            ? [$firstEmployeeId, $secondEmployeeId]
            : [$secondEmployeeId, $firstEmployeeId];
    }
}

