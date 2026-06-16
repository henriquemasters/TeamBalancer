<?php

namespace App\Services\Distribution;

use App\Services\Distribution\Data\DistributionSolverAssignment;
use App\Services\Distribution\Data\DistributionSolverResult;
use App\Services\Distribution\Data\DistributionSolverStatus;

class GlpkSolutionParser
{
    /**
     * @param  array<string, array{employee_id: int, box_number: int}>  $variableMap
     */
    public function parse(string $solutionText, array $variableMap): DistributionSolverResult
    {
        $status = $this->parseStatus($solutionText);
        $objectiveValue = $this->parseObjectiveValue($solutionText);

        if ($status === DistributionSolverStatus::Infeasible) {
            return new DistributionSolverResult($status, objectiveValue: $objectiveValue, rawOutput: $solutionText);
        }

        if ($status === DistributionSolverStatus::Error) {
            return new DistributionSolverResult($status, message: 'GLPK returned an unrecognized solution status.', rawOutput: $solutionText);
        }

        $assignments = [];

        foreach (preg_split('/\R/', $solutionText) ?: [] as $line) {
            $tokens = preg_split('/\s+/', trim($line)) ?: [];

            foreach ($tokens as $index => $token) {
                if (! isset($variableMap[$token])) {
                    continue;
                }

                $activityToken = $tokens[$index + 1] ?? null;

                if ($activityToken === '*') {
                    $activityToken = $tokens[$index + 2] ?? null;
                }

                if ($activityToken === null || (float) $activityToken < 0.5) {
                    continue;
                }

                $assignments[] = new DistributionSolverAssignment(
                    employeeId: $variableMap[$token]['employee_id'],
                    boxNumber: $variableMap[$token]['box_number'],
                );
            }
        }

        return new DistributionSolverResult(
            status: $status,
            assignments: $assignments,
            objectiveValue: $objectiveValue,
            rawOutput: $solutionText,
        );
    }

    private function parseStatus(string $solutionText): DistributionSolverStatus
    {
        if (str_contains($solutionText, 'NO INTEGER FEASIBLE SOLUTION')) {
            return DistributionSolverStatus::Infeasible;
        }

        if (preg_match('/Status:\s+INTEGER OPTIMAL\b/', $solutionText) === 1) {
            return DistributionSolverStatus::Optimal;
        }

        if (preg_match('/Status:\s+INTEGER NON-OPTIMAL\b/', $solutionText) === 1) {
            return DistributionSolverStatus::Feasible;
        }

        if (preg_match('/Status:\s+OPTIMAL\b/', $solutionText) === 1) {
            return DistributionSolverStatus::Optimal;
        }

        return DistributionSolverStatus::Error;
    }

    private function parseObjectiveValue(string $solutionText): ?float
    {
        if (preg_match('/Objective:\s+\S+\s+=\s+([-+0-9.Ee]+)/', $solutionText, $matches) !== 1) {
            return null;
        }

        return (float) $matches[1];
    }
}
