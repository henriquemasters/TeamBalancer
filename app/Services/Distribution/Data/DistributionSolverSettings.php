<?php

namespace App\Services\Distribution\Data;

final readonly class DistributionSolverSettings
{
    public function __construct(
        public int $totalBoxes,
        public int $boxCapacity,
        public int $maxAttempts,
        public int $sameBoxHistoryPenalty,
    ) {}
}
