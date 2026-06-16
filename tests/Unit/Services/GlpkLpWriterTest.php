<?php

namespace Tests\Unit\Services;

use App\Services\Distribution\Data\DistributionProblem;
use App\Services\Distribution\Data\DistributionSolverEmployee;
use App\Services\Distribution\Data\DistributionSolverSettings;
use App\Services\Distribution\GlpkLpWriter;
use PHPUnit\Framework\TestCase;

class GlpkLpWriterTest extends TestCase
{
    public function test_it_writes_lp_model_for_fixed_employee_distribution(): void
    {
        $problem = new DistributionProblem(
            settings: new DistributionSolverSettings(
                totalBoxes: 2,
                boxCapacity: 1,
                maxAttempts: 10,
                sameBoxHistoryPenalty: 7,
            ),
            employees: [
                new DistributionSolverEmployee(1, 'A', 10),
                new DistributionSolverEmployee(2, 'B', 5),
            ],
            incompatibilityMap: [
                1 => [2],
                2 => [1],
            ],
            historicalBoxMap: [
                1 => [1 => 1],
            ],
        );

        $model = (new GlpkLpWriter)->write($problem);

        $this->assertStringContainsString('Minimize', $model->content);
        $this->assertStringContainsString('assign_e1: x_e1_b1 + x_e1_b2 = 1', $model->content);
        $this->assertStringContainsString('capacity_b1: x_e1_b1 + x_e2_b1 <= 1', $model->content);
        $this->assertStringContainsString('incompat_e1_e2_b1: x_e1_b1 + x_e2_b1 <= 1', $model->content);
        $this->assertStringContainsString('total_b1_def: total_b1 - 10 x_e1_b1 - 5 x_e2_b1 = 0', $model->content);
        $this->assertStringContainsString('diff_def: diff - max_total + min_total = 0', $model->content);
        $this->assertStringContainsString('x_e1_b1', $model->content);
        $this->assertSame(['employee_id' => 1, 'box_number' => 1], $model->variableMap['x_e1_b1']);
    }

    public function test_it_writes_lp_model_for_global_participant_selection(): void
    {
        $problem = new DistributionProblem(
            settings: new DistributionSolverSettings(
                totalBoxes: 2,
                boxCapacity: 1,
                maxAttempts: 10,
                sameBoxHistoryPenalty: 0,
            ),
            employees: [
                new DistributionSolverEmployee(1, 'A', 10),
                new DistributionSolverEmployee(2, 'B', 5),
                new DistributionSolverEmployee(3, 'C', 1),
            ],
            incompatibilityMap: [],
            selectParticipantsGlobally: true,
        );

        $model = (new GlpkLpWriter)->write($problem);

        $this->assertStringContainsString('assign_e1: x_e1_b1 + x_e1_b2 - y_e1 = 0', $model->content);
        $this->assertStringContainsString('assign_e2: x_e2_b1 + x_e2_b2 - y_e2 = 0', $model->content);
        $this->assertStringContainsString('select_total: y_e1 + y_e2 + y_e3 = 2', $model->content);
        $this->assertStringContainsString(' y_e1', $model->content);
        $this->assertStringContainsString(' y_e2', $model->content);
        $this->assertStringContainsString(' y_e3', $model->content);
        $this->assertSame(['employee_id' => 1, 'box_number' => 1], $model->variableMap['x_e1_b1']);
        $this->assertArrayNotHasKey('y_e1', $model->variableMap);
    }
}
