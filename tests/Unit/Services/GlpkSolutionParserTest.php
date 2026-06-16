<?php

namespace Tests\Unit\Services;

use App\Services\Distribution\Data\DistributionSolverStatus;
use App\Services\Distribution\GlpkSolutionParser;
use PHPUnit\Framework\TestCase;

class GlpkSolutionParserTest extends TestCase
{
    public function test_it_parses_integer_optimal_assignments(): void
    {
        $solution = <<<'TXT'
Problem:
Status:     INTEGER OPTIMAL
Objective:  obj = 12 (MINimum)

   No. Column name       Activity     Lower bound   Upper bound
------ ------------    ------------- ------------- -------------
     1 x_e1_b1      *              1             0             1
     2 x_e1_b2      *              0             0             1
     3 x_e2_b1      *              0             0             1
     4 x_e2_b2      *              1             0             1
TXT;

        $result = (new GlpkSolutionParser)->parse($solution, [
            'x_e1_b1' => ['employee_id' => 1, 'box_number' => 1],
            'x_e1_b2' => ['employee_id' => 1, 'box_number' => 2],
            'x_e2_b1' => ['employee_id' => 2, 'box_number' => 1],
            'x_e2_b2' => ['employee_id' => 2, 'box_number' => 2],
        ]);

        $this->assertSame(DistributionSolverStatus::Optimal, $result->status);
        $this->assertSame(12.0, $result->objectiveValue);
        $this->assertCount(2, $result->assignments);
        $this->assertSame(1, $result->assignments[0]->employeeId);
        $this->assertSame(1, $result->assignments[0]->boxNumber);
        $this->assertSame(2, $result->assignments[1]->employeeId);
        $this->assertSame(2, $result->assignments[1]->boxNumber);
    }

    public function test_it_normalizes_infeasible_status(): void
    {
        $result = (new GlpkSolutionParser)->parse('Status:     INTEGER EMPTY'.PHP_EOL.'NO INTEGER FEASIBLE SOLUTION', []);

        $this->assertSame(DistributionSolverStatus::Infeasible, $result->status);
        $this->assertFalse($result->isUsable());
    }
}
