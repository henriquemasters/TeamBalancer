<?php

namespace App\Services\Distribution\Data;

final readonly class GlpkLpModel
{
    /**
     * @param  array<string, array{employee_id: int, box_number: int}>  $variableMap
     */
    public function __construct(
        public string $content,
        public array $variableMap,
    ) {}
}
