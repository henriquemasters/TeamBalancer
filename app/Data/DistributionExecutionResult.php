<?php

namespace App\Data;

use App\Models\DistributionRun;

/**
 * Representa o resultado padronizado de uma execução de distribuição.
 *
 * Este objeto reduz o acoplamento entre a camada de serviço e a interface,
 * expondo apenas as informações necessárias para feedback e navegação.
 */
 final readonly class DistributionExecutionResult
{
    public function __construct(
        public bool $success,
        public ?int $distributionRunId,
        public string $message,
        public int $attemptsUsed,
        public ?int $score = null,
    ) {}

    /**
     * Cria um resultado de sucesso a partir da execução persistida.
     */
    public static function successful(DistributionRun $distributionRun, string $message, int $attemptsUsed, int $score): self
    {
        return new self(
            success: true,
            distributionRunId: $distributionRun->id,
            message: $message,
            attemptsUsed: $attemptsUsed,
            score: $score,
        );
    }

    /**
     * Cria um resultado de falha a partir da execução persistida.
     */
    public static function failed(DistributionRun $distributionRun, string $message, int $attemptsUsed): self
    {
        return new self(
            success: false,
            distributionRunId: $distributionRun->id,
            message: $message,
            attemptsUsed: $attemptsUsed,
            score: null,
        );
    }
}

