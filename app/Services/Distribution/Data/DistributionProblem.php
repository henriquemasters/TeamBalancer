<?php

namespace App\Services\Distribution\Data;

final readonly class DistributionProblem
{
    /**
     * @param  list<DistributionSolverEmployee>  $employees
     * @param  array<int, list<int>>  $incompatibilityMap
     * @param  array<int, array<int, int>>  $historicalBoxMap
     */
    public function __construct(
        public DistributionSolverSettings $settings,
        public array $employees,
        public array $incompatibilityMap,
        public array $historicalBoxMap = [],
        public bool $selectParticipantsGlobally = false,
    ) {}

    /**
     * @return list<int>
     */
    public function employeeIds(): array
    {
        return array_map(static fn (DistributionSolverEmployee $employee): int => $employee->id, $this->employees);
    }
}
