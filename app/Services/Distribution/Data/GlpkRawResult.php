<?php

namespace App\Services\Distribution\Data;

final readonly class GlpkRawResult
{
    public function __construct(
        public int $exitCode,
        public string $stdout,
        public string $stderr,
        public string $solutionText,
        public bool $timedOut = false,
    ) {}
}
