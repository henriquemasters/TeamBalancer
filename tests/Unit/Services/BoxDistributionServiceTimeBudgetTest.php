<?php

namespace Tests\Unit\Services;

use App\Services\BoxDistributionService;
use Tests\TestCase;

class BoxDistributionServiceTimeBudgetTest extends TestCase
{
    public function test_it_stops_automatic_candidate_search_before_php_execution_timeout(): void
    {
        $previousMaxExecutionTime = ini_get('max_execution_time');

        ini_set('max_execution_time', '120');

        try {
            $service = new class extends BoxDistributionService
            {
                public function shouldStop(float $startedAt): bool
                {
                    return $this->shouldStopAutomaticCandidateSearch($startedAt);
                }

                protected function solverDriver(): string
                {
                    return 'glpk';
                }

                protected function solverTimeout(): int
                {
                    return 30;
                }
            };

            $this->assertFalse($service->shouldStop(microtime(true) - 10));
            $this->assertTrue($service->shouldStop(microtime(true) - 100));
        } finally {
            ini_set('max_execution_time', (string) $previousMaxExecutionTime);
        }
    }
}
