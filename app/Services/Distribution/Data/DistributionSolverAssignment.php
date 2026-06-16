<?php

namespace App\Services\Distribution\Data;

final readonly class DistributionSolverAssignment
{
    public function __construct(
        public int $employeeId,
        public int $boxNumber,
    ) {}
}
