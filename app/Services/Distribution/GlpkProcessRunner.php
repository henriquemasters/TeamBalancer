<?php

namespace App\Services\Distribution;

use App\Services\Distribution\Data\GlpkRawResult;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class GlpkProcessRunner
{
    public function run(string $binary, string $problemPath, string $solutionPath, int $timeout): GlpkRawResult
    {
        $process = new Process([$binary, '--lp', $problemPath, '-o', $solutionPath]);
        $process->setTimeout(max($timeout, 1));

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            return new GlpkRawResult(
                exitCode: -1,
                stdout: $process->getOutput(),
                stderr: $process->getErrorOutput(),
                solutionText: is_file($solutionPath) ? (string) file_get_contents($solutionPath) : '',
                timedOut: true,
            );
        }

        return new GlpkRawResult(
            exitCode: $process->getExitCode() ?? -1,
            stdout: $process->getOutput(),
            stderr: $process->getErrorOutput(),
            solutionText: is_file($solutionPath) ? (string) file_get_contents($solutionPath) : '',
        );
    }

    public function version(string $binary, int $timeout): string
    {
        $process = new Process([$binary, '--version']);
        $process->setTimeout(max($timeout, 1));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput() ?: $process->getOutput()));
        }

        return trim($process->getOutput());
    }
}
