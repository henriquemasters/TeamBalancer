<?php

namespace App\Services\Distribution;

use App\Services\Distribution\Data\DistributionProblem;
use App\Services\Distribution\Data\DistributionSolverEmployee;
use App\Services\Distribution\Data\GlpkLpModel;

class GlpkLpWriter
{
    public function write(DistributionProblem $problem): GlpkLpModel
    {
        $variableMap = [];
        $objectiveTerms = [];
        $constraints = [];
        $binaryVariables = [];
        $settings = $problem->settings;
        $boxNumbers = range(1, $settings->totalBoxes);

        foreach ($problem->employees as $employee) {
            foreach ($boxNumbers as $boxNumber) {
                $variableName = $this->assignmentVariableName($employee->id, $boxNumber);
                $variableMap[$variableName] = [
                    'employee_id' => $employee->id,
                    'box_number' => $boxNumber,
                ];
                $binaryVariables[] = $variableName;
            }

            if ($problem->selectParticipantsGlobally) {
                $binaryVariables[] = $this->participantVariableName($employee->id);
            }
        }

        $historyTerms = $this->buildHistoryObjectiveTerms($problem);
        $diffWeight = array_sum(array_map('intval', array_values($historyTerms))) + 1;
        $objectiveTerms[] = $this->formatTerm($diffWeight, 'diff');

        foreach ($historyTerms as $variableName => $coefficient) {
            if ($coefficient > 0) {
                $objectiveTerms[] = $this->formatTerm($coefficient, $variableName);
            }
        }

        foreach ($problem->employees as $employee) {
            $terms = array_map(
                fn (int $boxNumber): string => $this->assignmentVariableName($employee->id, $boxNumber),
                $boxNumbers,
            );

            if ($problem->selectParticipantsGlobally) {
                $constraints[] = sprintf(
                    ' assign_e%d: %s - %s = 0',
                    $employee->id,
                    implode(' + ', $terms),
                    $this->participantVariableName($employee->id),
                );

                continue;
            }

            $constraints[] = sprintf(' assign_e%d: %s = 1', $employee->id, implode(' + ', $terms));
        }

        if ($problem->selectParticipantsGlobally) {
            $participantTerms = array_map(
                fn (DistributionSolverEmployee $employee): string => $this->participantVariableName($employee->id),
                $problem->employees,
            );

            $constraints[] = sprintf(
                ' select_total: %s = %d',
                implode(' + ', $participantTerms),
                $settings->totalBoxes * $settings->boxCapacity,
            );
        }

        foreach ($boxNumbers as $boxNumber) {
            $terms = array_map(
                fn (DistributionSolverEmployee $employee): string => $this->assignmentVariableName($employee->id, $boxNumber),
                $problem->employees,
            );

            $constraints[] = sprintf(' capacity_b%d: %s <= %d', $boxNumber, implode(' + ', $terms), $settings->boxCapacity);
        }

        foreach ($this->incompatibilityPairs($problem) as [$leftEmployeeId, $rightEmployeeId]) {
            foreach ($boxNumbers as $boxNumber) {
                $constraints[] = sprintf(
                    ' incompat_e%d_e%d_b%d: %s + %s <= 1',
                    $leftEmployeeId,
                    $rightEmployeeId,
                    $boxNumber,
                    $this->assignmentVariableName($leftEmployeeId, $boxNumber),
                    $this->assignmentVariableName($rightEmployeeId, $boxNumber),
                );
            }
        }

        foreach ($boxNumbers as $boxNumber) {
            $productivityTerms = array_map(
                fn (DistributionSolverEmployee $employee): string => $this->formatTerm(
                    -1 * $employee->productivityLevel,
                    $this->assignmentVariableName($employee->id, $boxNumber),
                ),
                $problem->employees,
            );

            $constraints[] = sprintf(' total_b%d_def: total_b%d %s = 0', $boxNumber, $boxNumber, implode(' ', $productivityTerms));
            $constraints[] = sprintf(' max_ge_b%d: max_total - total_b%d >= 0', $boxNumber, $boxNumber);
            $constraints[] = sprintf(' min_le_b%d: min_total - total_b%d <= 0', $boxNumber, $boxNumber);
        }

        $constraints[] = ' diff_def: diff - max_total + min_total = 0';

        $bounds = [
            ' 0 <= diff',
            ' 0 <= max_total',
            ' 0 <= min_total',
        ];

        foreach ($boxNumbers as $boxNumber) {
            $bounds[] = sprintf(' 0 <= total_b%d', $boxNumber);
        }

        $content = implode(PHP_EOL, [
            'Minimize',
            ' obj: '.implode(' ', $objectiveTerms),
            'Subject To',
            ...$constraints,
            'Bounds',
            ...$bounds,
            'Binary',
            ...array_map(static fn (string $variable): string => ' '.$variable, $binaryVariables),
            'End',
            '',
        ]);

        return new GlpkLpModel($content, $variableMap);
    }

    private function assignmentVariableName(int $employeeId, int $boxNumber): string
    {
        return sprintf('x_e%d_b%d', $employeeId, $boxNumber);
    }

    private function participantVariableName(int $employeeId): string
    {
        return sprintf('y_e%d', $employeeId);
    }

    /**
     * @return array<string, int>
     */
    private function buildHistoryObjectiveTerms(DistributionProblem $problem): array
    {
        $terms = [];
        $penalty = $problem->settings->sameBoxHistoryPenalty;

        if ($penalty <= 0) {
            return $terms;
        }

        foreach ($problem->employees as $employee) {
            foreach ($problem->historicalBoxMap[$employee->id] ?? [] as $boxNumber => $visited) {
                if ((int) $visited !== 1) {
                    continue;
                }

                $terms[$this->assignmentVariableName($employee->id, (int) $boxNumber)] = $penalty;
            }
        }

        return $terms;
    }

    /**
     * @return list<array{int, int}>
     */
    private function incompatibilityPairs(DistributionProblem $problem): array
    {
        $selected = array_fill_keys($problem->employeeIds(), true);
        $pairs = [];

        foreach ($problem->incompatibilityMap as $employeeId => $incompatibleIds) {
            if (! isset($selected[$employeeId])) {
                continue;
            }

            foreach ($incompatibleIds as $incompatibleId) {
                if (! isset($selected[$incompatibleId])) {
                    continue;
                }

                $left = min((int) $employeeId, (int) $incompatibleId);
                $right = max((int) $employeeId, (int) $incompatibleId);
                $pairs[$left.'-'.$right] = [$left, $right];
            }
        }

        return array_values($pairs);
    }

    private function formatTerm(int $coefficient, string $variableName): string
    {
        if ($coefficient === 1) {
            return '+ '.$variableName;
        }

        if ($coefficient === -1) {
            return '- '.$variableName;
        }

        if ($coefficient < 0) {
            return '- '.abs($coefficient).' '.$variableName;
        }

        return '+ '.$coefficient.' '.$variableName;
    }
}
