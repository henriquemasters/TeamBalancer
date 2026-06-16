<?php

namespace App\Services\Distribution;

use App\Services\Distribution\Contracts\DistributionSolver;
use App\Services\Distribution\Data\DistributionProblem;
use App\Services\Distribution\Data\DistributionSolverResult;
use App\Services\Distribution\Data\DistributionSolverStatus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class GlpkDistributionSolver implements DistributionSolver
{
    public function __construct(
        private readonly GlpkLpWriter $writer = new GlpkLpWriter,
        private readonly GlpkProcessRunner $runner = new GlpkProcessRunner,
        private readonly GlpkSolutionParser $parser = new GlpkSolutionParser,
    ) {}

    public function solve(DistributionProblem $problem): DistributionSolverResult
    {
        $preflightError = $this->preflight();

        if ($preflightError !== null) {
            return new DistributionSolverResult(
                status: DistributionSolverStatus::Error,
                message: $preflightError,
            );
        }

        $binary = $this->binary();
        $timeout = $this->timeout();
        $runDirectory = rtrim($this->workDirectory(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.(string) Str::uuid();

        try {
            File::ensureDirectoryExists($runDirectory);

            $model = $this->writer->write($problem);
            $problemPath = $runDirectory.DIRECTORY_SEPARATOR.'problem.lp';
            $solutionPath = $runDirectory.DIRECTORY_SEPARATOR.'solution.txt';

            File::put($problemPath, $model->content);

            $rawResult = $this->runner->run($binary, $problemPath, $solutionPath, $timeout);

            if ($rawResult->timedOut) {
                return new DistributionSolverResult(
                    status: DistributionSolverStatus::Timeout,
                    message: 'GLPK timed out before returning a solution.',
                    rawOutput: trim($rawResult->stdout.PHP_EOL.$rawResult->stderr),
                );
            }

            if ($rawResult->solutionText === '' && $rawResult->exitCode !== 0) {
                return new DistributionSolverResult(
                    status: DistributionSolverStatus::Error,
                    message: 'GLPK failed without producing a solution file.',
                    rawOutput: trim($rawResult->stdout.PHP_EOL.$rawResult->stderr),
                );
            }

            $result = $this->parser->parse($rawResult->solutionText, $model->variableMap);

            if ($result->isUsable() || $result->status === DistributionSolverStatus::Infeasible) {
                File::deleteDirectory($runDirectory);
            }

            return $result;
        } catch (Throwable $exception) {
            return new DistributionSolverResult(
                status: DistributionSolverStatus::Error,
                message: $exception->getMessage(),
            );
        }
    }

    private function preflight(): ?string
    {
        if (! function_exists('proc_open')) {
            return 'proc_open is not available for GLPK execution.';
        }

        $workDirectory = $this->workDirectory();

        try {
            File::ensureDirectoryExists($workDirectory);
        } catch (Throwable $exception) {
            return 'Could not create GLPK work directory: '.$exception->getMessage();
        }

        if (! is_writable($workDirectory)) {
            return 'GLPK work directory is not writable: '.$workDirectory;
        }

        try {
            $version = $this->runner->version($this->binary(), min($this->timeout(), 3));
        } catch (Throwable $exception) {
            return 'Could not execute GLPK binary: '.$exception->getMessage();
        }

        if ($version === '') {
            return 'GLPK binary did not return version information.';
        }

        return null;
    }

    private function binary(): string
    {
        return (string) config('box_distribution.solver.glpk_binary', 'glpsol');
    }

    private function timeout(): int
    {
        return max((int) config('box_distribution.solver.timeout_seconds', 10), 1);
    }

    private function workDirectory(): string
    {
        return (string) config('box_distribution.solver.work_dir', storage_path('app/distribution-solver'));
    }
}
