<?php

namespace App\Services;

use App\Models\DistributionAssignment;
use App\Models\DistributionRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DistributionJustificationAiService
{
    /**
     * Gera uma justificativa estruturada para uma execução de distribuição.
     *
     * @return array{headline: string, summary: string, details: list<string>, attention_level: string}|null
     */
    public function generate(DistributionRun $distributionRun): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $response = Http::withToken((string) config('services.openai.api_key'))
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post('https://api.openai.com/v1/responses', [
                'model' => (string) config('services.openai.justification_model', 'gpt-5.2'),
                'instructions' => $this->humanizedInstructions(),
                'input' => [
                    [
                        'role' => 'user',
                        'content' => json_encode($this->facts($distributionRun), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    ],
                ],
                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => 'distribution_justification',
                        'strict' => true,
                        'schema' => $this->schema(),
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(sprintf(
                'OpenAI HTTP %d: %s',
                $response->status(),
                Str::limit($this->responseErrorMessage($response->json()) ?? $response->body(), 700, ''),
            ));
        }

        return $this->validatedPayload($this->extractText($response->json()));
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.openai.justification_enabled')
            && filled(config('services.openai.api_key'));
    }

    private function humanizedInstructions(): string
    {
        return <<<'TEXT'
Voce escreve a leitura final de uma distribuicao de colaboradores em boxes para um usuario administrativo.
Escreva em portugues do Brasil, com tom humano, claro e operacional.
Fale como uma pessoa explicando o resultado para outra pessoa no trabalho.
Use frases curtas e naturais. Evite linguagem de sistema, relatorio tecnico ou auditoria.
Use apenas os fatos enviados no JSON. Nao invente nomes, regras, causas ou conclusoes.
Nao diga que a distribuicao e perfeita.
Nao exponha detalhes de algoritmo, score, tentativa, JSON, payload, schema, parametros ou processamento interno.
Troque termos tecnicos por linguagem de negocio:
- "diferenca de produtividade" pode virar "distancia entre o box mais forte e o mais leve";
- "capacidade respeitada" pode virar "ninguem foi colocado acima do limite do box";
- "incompatibilidades respeitadas" pode virar "as restricoes cadastradas foram consideradas";
- "rotatividade" deve ser explicada como alternancia de participacao entre colaboradores.
Se a diferenca entre boxes for baixa, transmita que o resultado ficou bem distribuido.
Se a diferenca for media, diga que o resultado esta utilizavel, mas vale acompanhar.
Se a diferenca for alta, diga com cuidado que merece revisao antes de usar como decisao final.
Se a execucao for automatica, explique em linguagem simples o equilibrio entre deixar os boxes parecidos e alternar participantes.
O headline deve parecer um selo curto, nao um diagnostico tecnico.
O summary deve ter no maximo 2 frases.
Cada item de details deve ser uma observacao pratica para o usuario entender o resultado.
Nao use HTML.
TEXT;
    }

    /**
     * @return array<string, mixed>
     */
    public function facts(DistributionRun $distributionRun): array
    {
        $distributionRun->loadMissing('assignments');

        $lookbackRuns = max((int) config('box_distribution.scoring.history_lookback_runs', 10), 0);
        $participationStats = $this->recentParticipationStats($distributionRun, $lookbackRuns);
        $boxCounts = $distributionRun->assignments
            ->groupBy('box_number')
            ->map(static fn ($assignments): int => $assignments->count());

        return [
            'mode' => $this->isAutomatic($distributionRun) ? 'automatic' : 'manual',
            'interpretation' => $this->interpretation((int) $distributionRun->productivity_difference),
            'productivity_difference' => (int) $distributionRun->productivity_difference,
            'highest_box_productivity' => (int) $distributionRun->max_box_productivity,
            'lowest_box_productivity' => (int) $distributionRun->min_box_productivity,
            'average_productivity_per_box' => (float) $distributionRun->average_productivity,
            'total_productivity' => (int) $distributionRun->total_productivity,
            'total_employees' => (int) $distributionRun->total_employees,
            'box_count' => $boxCounts->count(),
            'max_employees_in_box' => (int) ($boxCounts->max() ?? 0),
            'attempts_used' => (int) $distributionRun->attempts_used,
            'capacity_respected' => true,
            'incompatibilities_respected' => true,
            'recent_participation_lookback_runs' => $lookbackRuns,
            'recent_participation_min' => $participationStats['min'] ?? null,
            'recent_participation_max' => $participationStats['max'] ?? null,
            'recent_participation_average' => $participationStats['average'] ?? null,
        ];
    }

    private function instructions(): string
    {
        return <<<'TEXT'
Você explica resultados de distribuição de colaboradores em boxes para um usuário administrativo.
Escreva em português do Brasil, de forma simples, objetiva e amigável.
Use apenas os fatos enviados no JSON. Não invente dados, nomes, regras ou conclusões.
Não diga que a distribuição é perfeita.
Se a diferença de produtividade for alta, mencione que merece atenção.
Se a execução for automática, explique a relação entre equilíbrio e rotatividade.
Não exponha detalhes técnicos de algoritmo.
Não use HTML.
TEXT;
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['headline', 'summary', 'details', 'attention_level'],
            'properties' => [
                'headline' => [
                    'type' => 'string',
                    'description' => 'Selo curto e humano, por exemplo: "Resultado bem distribuido" ou "Vale revisar antes de usar".',
                ],
                'summary' => [
                    'type' => 'string',
                    'description' => 'Resumo em ate 2 frases, sem termos tecnicos e sem explicar o algoritmo.',
                ],
                'details' => [
                    'type' => 'array',
                    'description' => 'Observacoes praticas para uma pessoa entender o resultado.',
                    'minItems' => 2,
                    'maxItems' => 4,
                    'items' => [
                        'type' => 'string',
                        'description' => 'Uma frase curta, natural e operacional.',
                    ],
                ],
                'attention_level' => [
                    'type' => 'string',
                    'enum' => ['balanced', 'attention', 'review'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array{headline: string, summary: string, details: list<string>, attention_level: string}|null
     */
    private function validatedPayload(?array $payload): ?array
    {
        if ($payload === null) {
            throw new RuntimeException('A resposta da OpenAI nao trouxe um JSON estruturado legivel.');
        }

        $headline = $this->plainText($payload['headline'] ?? '');
        $summary = $this->plainText($payload['summary'] ?? '');
        $attentionLevel = trim((string) ($payload['attention_level'] ?? ''));
        $details = $payload['details'] ?? null;

        if ($headline === '' || $summary === '' || ! is_array($details)) {
            throw new RuntimeException('A resposta da OpenAI veio sem headline, summary ou details validos.');
        }

        if (! in_array($attentionLevel, ['balanced', 'attention', 'review'], true)) {
            throw new RuntimeException('A resposta da OpenAI trouxe um attention_level invalido.');
        }

        $details = array_values(array_filter(array_map(
            fn (mixed $detail): string => $this->plainText($detail),
            $details,
        )));

        if (count($details) === 0) {
            throw new RuntimeException('A resposta da OpenAI nao trouxe observacoes validas em details.');
        }

        return [
            'headline' => Str::limit($headline, 80, ''),
            'summary' => Str::limit($summary, 700, ''),
            'details' => array_map(static fn (string $detail): string => Str::limit($detail, 220, ''), array_slice($details, 0, 4)),
            'attention_level' => $attentionLevel,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $response
     * @return array<string, mixed>|null
     */
    private function extractText(?array $response): ?array
    {
        $text = $response['output_text'] ?? null;

        if (! is_string($text)) {
            $text = $this->findOutputText($response ?? []);
        }

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('A resposta da OpenAI nao trouxe output_text.');
        }

        try {
            $payload = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('A resposta da OpenAI nao era um JSON valido: '.$exception->getMessage(), previous: $exception);
        }

        if (! is_array($payload)) {
            throw new RuntimeException('A resposta da OpenAI decodificou para um valor que nao e objeto JSON.');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    private function responseErrorMessage(?array $response): ?string
    {
        $message = data_get($response, 'error.message');

        return is_string($message) && trim($message) !== '' ? trim($message) : null;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function findOutputText(array $node): ?string
    {
        foreach ($node as $key => $value) {
            if (($key === 'text' || $key === 'output_text') && is_string($value)) {
                return $value;
            }

            if (is_array($value)) {
                $found = $this->findOutputText($value);

                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    private function plainText(mixed $value): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)) ?? '');
    }

    /**
     * @return array{min: int, max: int, average: float}|null
     */
    private function recentParticipationStats(DistributionRun $distributionRun, int $lookbackRuns): ?array
    {
        if ($lookbackRuns === 0 || $distributionRun->assignments->isEmpty()) {
            return null;
        }

        $employeeIds = $distributionRun->assignments
            ->pluck('employee_id')
            ->map(static fn (int $employeeId): int => (int) $employeeId)
            ->values();

        $previousRunIds = DistributionRun::query()
            ->successful()
            ->where('id', '<>', $distributionRun->id)
            ->where('executed_at', '<=', $distributionRun->executed_at)
            ->latestExecuted()
            ->limit($lookbackRuns)
            ->pluck('id');

        if ($previousRunIds->isEmpty()) {
            return ['min' => 0, 'max' => 0, 'average' => 0.0];
        }

        $participationCounts = DistributionAssignment::query()
            ->whereIn('distribution_run_id', $previousRunIds)
            ->whereIn('employee_id', $employeeIds)
            ->select('employee_id', DB::raw('count(*) as participation_count'))
            ->groupBy('employee_id')
            ->pluck('participation_count', 'employee_id');

        $counts = $employeeIds
            ->map(static fn (int $employeeId): int => (int) ($participationCounts[$employeeId] ?? 0));

        return [
            'min' => (int) $counts->min(),
            'max' => (int) $counts->max(),
            'average' => round((float) $counts->average(), 1),
        ];
    }

    private function isAutomatic(DistributionRun $distributionRun): bool
    {
        return str_contains(mb_strtolower((string) $distributionRun->message), 'autom');
    }

    private function interpretation(int $productivityDifference): string
    {
        return match (true) {
            $productivityDifference <= 2 => 'equilibrio_priorizado',
            $productivityDifference <= 5 => 'equilibrio_com_rotatividade',
            default => 'rotatividade_com_atencao_ao_equilibrio',
        };
    }
}
