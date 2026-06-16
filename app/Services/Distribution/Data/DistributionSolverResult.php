<?php

namespace App\Services\Distribution\Data;

final readonly class DistributionSolverResult
{
    /**
     * @param  list<DistributionSolverAssignment>  $assignments
     */
    public function __construct(
        public DistributionSolverStatus $status,
        public array $assignments = [],
        public ?float $objectiveValue = null,
        public ?string $message = null,
        public ?string $rawOutput = null,
    ) {}

    public function isUsable(): bool
    {
        return in_array($this->status, [
            DistributionSolverStatus::Optimal,
            DistributionSolverStatus::Feasible,
        ], true);
    }
}
