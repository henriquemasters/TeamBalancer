<?php

use App\Services\Distribution\Data\DistributionProblem;
use App\Services\Distribution\Data\DistributionSolverEmployee;
use App\Services\Distribution\Data\DistributionSolverSettings;
use App\Services\Distribution\GlpkLpWriter;
use App\Services\Distribution\GlpkProcessRunner;
use App\Services\Distribution\GlpkSolutionParser;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('distribution:solver-check', function () {
    $driver = (string) config('box_distribution.solver.driver', 'php');
    $binary = (string) config('box_distribution.solver.glpk_binary', 'glpsol');
    $timeout = max((int) config('box_distribution.solver.timeout_seconds', 10), 1);
    $workDirectory = (string) config('box_distribution.solver.work_dir', storage_path('app/distribution-solver'));

    $this->line('driver: '.$driver);
    $this->line('binary: '.$binary);
    $this->line('proc_open: '.(function_exists('proc_open') ? 'available' : 'unavailable'));
    $this->line('work_dir: '.$workDirectory);

    if (! function_exists('proc_open')) {
        $this->error('proc_open is required to execute GLPK.');

        return Command::FAILURE;
    }

    File::ensureDirectoryExists($workDirectory);

    if (! is_writable($workDirectory)) {
        $this->error('work_dir is not writable.');

        return Command::FAILURE;
    }

    $runner = new GlpkProcessRunner;

    try {
        $version = $runner->version($binary, min($timeout, 3));
    } catch (Throwable $exception) {
        $this->error('version: failed - '.$exception->getMessage());

        return Command::FAILURE;
    }

    $this->line('version: '.$version);

    $runDirectory = rtrim($workDirectory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'check-'.Str::uuid();
    File::ensureDirectoryExists($runDirectory);

    $problemPath = $runDirectory.DIRECTORY_SEPARATOR.'problem.lp';
    $solutionPath = $runDirectory.DIRECTORY_SEPARATOR.'solution.txt';

    File::put($problemPath, implode(PHP_EOL, [
        'Minimize',
        ' obj: x',
        'Subject To',
        ' c1: x >= 1',
        'Binary',
        ' x',
        'End',
        '',
    ]));

    $rawResult = $runner->run($binary, $problemPath, $solutionPath, $timeout);

    if ($rawResult->timedOut) {
        $this->error('minimal_problem: timeout');

        return Command::FAILURE;
    }

    $result = (new GlpkSolutionParser)->parse($rawResult->solutionText, [
        'x' => ['employee_id' => 1, 'box_number' => 1],
    ]);

    File::deleteDirectory($runDirectory);

    $this->line('minimal_problem: '.$result->status->value);

    if (! $result->isUsable()) {
        $this->error('GLPK did not solve the minimal problem.');

        return Command::FAILURE;
    }

    $globalRunDirectory = rtrim($workDirectory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'global-check-'.Str::uuid();
    File::ensureDirectoryExists($globalRunDirectory);

    $globalProblemPath = $globalRunDirectory.DIRECTORY_SEPARATOR.'problem.lp';
    $globalSolutionPath = $globalRunDirectory.DIRECTORY_SEPARATOR.'solution.txt';
    $globalProblem = new DistributionProblem(
        settings: new DistributionSolverSettings(
            totalBoxes: 2,
            boxCapacity: 1,
            maxAttempts: 1,
            sameBoxHistoryPenalty: 0,
        ),
        employees: [
            new DistributionSolverEmployee(1, 'A', 10),
            new DistributionSolverEmployee(2, 'B', 5),
            new DistributionSolverEmployee(3, 'C', 1),
        ],
        incompatibilityMap: [
            1 => [2],
            2 => [1],
        ],
        selectParticipantsGlobally: true,
    );
    $globalModel = (new GlpkLpWriter)->write($globalProblem);

    File::put($globalProblemPath, $globalModel->content);

    $globalRawResult = $runner->run($binary, $globalProblemPath, $globalSolutionPath, $timeout);

    if ($globalRawResult->timedOut) {
        $this->error('global_selection_problem: timeout');

        return Command::FAILURE;
    }

    $globalResult = (new GlpkSolutionParser)->parse($globalRawResult->solutionText, $globalModel->variableMap);

    File::deleteDirectory($globalRunDirectory);

    $this->line('global_selection_problem: '.$globalResult->status->value);

    if (! $globalResult->isUsable()) {
        $this->error('GLPK did not solve the global selection problem.');

        return Command::FAILURE;
    }

    if (count($globalResult->assignments) !== $globalProblem->settings->totalBoxes * $globalProblem->settings->boxCapacity) {
        $this->error('GLPK returned an invalid number of global selection assignments.');

        return Command::FAILURE;
    }

    $this->info('Solver check completed successfully.');

    return Command::SUCCESS;
})->purpose('Check configured GLPK distribution solver');
