<?php

namespace Tests\Feature\Services;

use App\Enums\DistributionRunStatus;
use App\Jobs\GenerateDistributionJustification;
use App\Models\DistributionRun;
use App\Models\Employee;
use App\Services\DistributionJustificationAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class DistributionJustificationAiServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_does_not_call_openai_when_feature_is_disabled(): void
    {
        config([
            'services.openai.api_key' => 'test-key',
            'services.openai.justification_enabled' => false,
        ]);

        Http::fake();

        $service = new DistributionJustificationAiService;

        $this->assertNull($service->generate($this->successfulRun()));

        Http::assertNothingSent();
    }

    public function test_it_generates_a_valid_structured_justification(): void
    {
        config([
            'services.openai.api_key' => 'test-key',
            'services.openai.justification_model' => 'gpt-5.2',
            'services.openai.justification_enabled' => true,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'output_text' => json_encode([
                    'headline' => 'Equilíbrio com rotatividade',
                    'summary' => 'A distribuição manteve os boxes próximos em produtividade e favoreceu a rotatividade recente.',
                    'details' => [
                        'A diferença entre maior e menor box foi de 2 pontos.',
                        'Capacidade e incompatibilidades foram respeitadas.',
                    ],
                    'attention_level' => 'balanced',
                ], JSON_UNESCAPED_UNICODE),
            ]),
        ]);

        $service = new DistributionJustificationAiService;
        $justification = $service->generate($this->successfulRun());

        $this->assertSame('Equilíbrio com rotatividade', $justification['headline']);
        $this->assertSame('balanced', $justification['attention_level']);
        $this->assertCount(2, $justification['details']);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.openai.com/v1/responses'
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && str_contains((string) data_get($request->data(), 'instructions'), 'tom humano')
            && str_contains((string) data_get($request->data(), 'instructions'), 'Evite linguagem de sistema')
            && data_get($request->data(), 'text.format.type') === 'json_schema');
    }

    public function test_job_persists_generated_justification(): void
    {
        config([
            'services.openai.api_key' => 'test-key',
            'services.openai.justification_enabled' => true,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'output_text' => json_encode([
                    'headline' => 'Rotatividade explicada',
                    'summary' => 'A distribuição aceitou pequena variação de produtividade para melhorar a rotatividade.',
                    'details' => [
                        'A diferença ficou dentro da faixa aceitável.',
                        'Os limites de capacidade foram respeitados.',
                    ],
                    'attention_level' => 'attention',
                ], JSON_UNESCAPED_UNICODE),
            ]),
        ]);

        $run = $this->successfulRun();

        (new GenerateDistributionJustification($run->id))
            ->handle(app(DistributionJustificationAiService::class));

        $run->refresh();

        $this->assertSame('Rotatividade explicada', $run->ai_justification_headline);
        $this->assertSame('attention', $run->ai_justification_level);
        $this->assertSame('completed', $run->ai_justification_status);
        $this->assertNull($run->ai_justification_error);
        $this->assertNotNull($run->ai_justification_generated_at);
        $this->assertSame([
            'A diferença ficou dentro da faixa aceitável.',
            'Os limites de capacidade foram respeitados.',
        ], $run->ai_justification_details);
    }

    public function test_job_records_failure_when_openai_does_not_return_valid_payload(): void
    {
        config([
            'services.openai.api_key' => 'test-key',
            'services.openai.justification_enabled' => true,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response(['output_text' => 'invalid-json']),
        ]);

        $run = $this->successfulRun();

        (new GenerateDistributionJustification($run->id))
            ->handle(app(DistributionJustificationAiService::class));

        $run->refresh();

        $this->assertSame('failed', $run->ai_justification_status);
        $this->assertStringContainsString('JSON valido', (string) $run->ai_justification_error);
        $this->assertNull($run->ai_justification_generated_at);
    }

    public function test_it_normalizes_extra_details_and_basic_html_from_openai(): void
    {
        config([
            'services.openai.api_key' => 'test-key',
            'services.openai.justification_enabled' => true,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'output_text' => json_encode([
                    'headline' => '<strong>Resultado bem distribuido</strong>',
                    'summary' => '<p>Os boxes ficaram proximos e a escala pode ser usada com tranquilidade.</p>',
                    'details' => [
                        '<span>O box mais forte ficou perto do box mais leve.</span>',
                        'As restricoes cadastradas foram consideradas.',
                        'Ninguem ficou acima do limite do box.',
                        'A alternancia de participantes foi levada em conta.',
                        'Este detalhe extra deve ser cortado.',
                    ],
                    'attention_level' => 'balanced',
                ], JSON_UNESCAPED_UNICODE),
            ]),
        ]);

        $justification = (new DistributionJustificationAiService)->generate($this->successfulRun());

        $this->assertSame('Resultado bem distribuido', $justification['headline']);
        $this->assertSame('Os boxes ficaram proximos e a escala pode ser usada com tranquilidade.', $justification['summary']);
        $this->assertCount(4, $justification['details']);
        $this->assertSame('O box mais forte ficou perto do box mais leve.', $justification['details'][0]);
    }

    public function test_it_reports_openai_http_errors(): void
    {
        config([
            'services.openai.api_key' => 'test-key',
            'services.openai.justification_enabled' => true,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'error' => [
                    'message' => 'The model does not exist or you do not have access to it.',
                ],
            ], 404),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('OpenAI HTTP 404');

        (new DistributionJustificationAiService)->generate($this->successfulRun());
    }

    private function successfulRun(): DistributionRun
    {
        $employeeA = Employee::factory()->create(['productivity_level' => 10]);
        $employeeB = Employee::factory()->create(['productivity_level' => 8]);

        $run = DistributionRun::query()->create([
            'status' => DistributionRunStatus::Success->value,
            'total_employees' => 2,
            'total_productivity' => 18,
            'average_productivity' => 9,
            'max_box_productivity' => 10,
            'min_box_productivity' => 8,
            'productivity_difference' => 2,
            'attempts_used' => 10,
            'message' => 'Distribuição automática executada com sucesso.',
            'executed_at' => now(),
        ]);

        $run->assignments()->create([
            'box_number' => 1,
            'employee_id' => $employeeA->id,
            'productivity_snapshot' => 10,
        ]);
        $run->assignments()->create([
            'box_number' => 2,
            'employee_id' => $employeeB->id,
            'productivity_snapshot' => 8,
        ]);

        return $run;
    }
}
