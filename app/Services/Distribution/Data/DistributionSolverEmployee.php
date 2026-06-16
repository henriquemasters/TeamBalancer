<?php

namespace App\Services\Distribution\Data;

final readonly class DistributionSolverEmployee
{
    public function __construct(
        public int $id,
        public string $name,
        public int $productivityLevel,
    ) {}
}
