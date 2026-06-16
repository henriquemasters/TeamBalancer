<?php

namespace App\Services\Distribution\Contracts;

use App\Services\Distribution\Data\DistributionProblem;
use App\Services\Distribution\Data\DistributionSolverResult;

interface DistributionSolver
{
    public function solve(DistributionProblem $problem): DistributionSolverResult;
}
