<?php

namespace App\Enums;

/**
 * Enum que representa os estados possíveis de uma execução de distribuição.
 *
 * Os valores são persistíveis em banco e reutilizáveis nas camadas de
 * configuração, serviço e interface administrativa.
 */
enum DistributionRunStatus: string
{
    case Success = 'success';
    case Failed = 'failed';

    /**
     * Retorna o rótulo em português para exibição na interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Success => 'Sucesso',
            self::Failed => 'Falha',
        };
    }

    /**
     * Retorna todos os valores persistíveis da enum na ordem declarada.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}

