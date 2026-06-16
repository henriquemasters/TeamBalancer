<?php

namespace App\Jobs;

use App\Models\DistributionRun;
use App\Services\DistributionJustificationAiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class GenerateDistributionJustification implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(public int $distributionRunId) {}

    public function handle(DistributionJustificationAiService $service): void
    {
        $distributionRun = DistributionRun::query()
            ->with('assignments')
            ->find($this->distributionRunId);

        if (! $distributionRun instanceof DistributionRun || $distributionRun->status !== 'success') {
            return;
        }

        if (filled($distributionRun->ai_justification_generated_at)) {
            return;
        }

        $distributionRun->forceFill([
            'ai_justification_status' => 'processing',
            'ai_justification_error' => null,
        ])->save();

        try {
            $justification = $service->generate($distributionRun);

            if ($justification === null) {
                $distributionRun->forceFill([
                    'ai_justification_status' => 'failed',
                    'ai_justification_error' => 'A IA nao retornou uma justificativa valida para esta execucao.',
                ])->save();

                return;
            }

            $distributionRun->forceFill([
                'ai_justification_headline' => $justification['headline'],
                'ai_justification_summary' => $justification['summary'],
                'ai_justification_details' => $justification['details'],
                'ai_justification_level' => $justification['attention_level'],
                'ai_justification_generated_at' => now(),
                'ai_justification_status' => 'completed',
                'ai_justification_error' => null,
            ])->save();
        } catch (Throwable $exception) {
            $distributionRun->forceFill([
                'ai_justification_status' => 'failed',
                'ai_justification_error' => Str::limit($exception->getMessage(), 1000, ''),
            ])->save();
        }
    }
}
