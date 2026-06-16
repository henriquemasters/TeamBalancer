<?php

namespace App\Services\Distribution\Data;

enum DistributionSolverStatus: string
{
    case Optimal = 'optimal';
    case Feasible = 'feasible';
    case Infeasible = 'infeasible';
    case Timeout = 'timeout';
    case Error = 'error';
}
