<x-filament-panels::page>
    @php
        $analytics = $this->getAnalytics();
        $period = $analytics['period'];
        $summary = $analytics['summary'];
        $trend = $analytics['trend'];
        $employees = $analytics['employees']['most_frequent'];
        $series = $trend['series'];
        $hasData = $summary['total_runs'] > 0;

        $trendClasses = match ($trend['direction']) {
            'down' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
            'up' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
            'stable' => 'border-cyan-200 bg-cyan-50 text-cyan-700 dark:border-cyan-500/30 dark:bg-cyan-500/10 dark:text-cyan-300',
            default => 'border-gray-200 bg-gray-50 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
        };

        $trendLabel = match ($trend['direction']) {
            'down' => 'Melhorou',
            'up' => 'Piorou',
            'stable' => 'Estável',
            default => 'Sem dados',
        };

        $trendText = match ($trend['direction']) {
            'down' => "A diferença caiu de {$trend['first_difference']} para {$trend['last_difference']} pontos no período.",
            'up' => "A diferença subiu de {$trend['first_difference']} para {$trend['last_difference']} pontos no período.",
            'stable' => $hasData ? "A diferença permaneceu em {$trend['last_difference']} pontos no período." : 'Não há execuções no período selecionado.',
            default => 'Não há execuções no período selecionado.',
        };
    @endphp

    <div class="space-y-6">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <h2 class="text-2xl font-semibold text-gray-950 dark:text-white">Dashboard de Distribuições</h2>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-gray-600 dark:text-gray-300">
                        Analise volume, equilíbrio e participação dos colaboradores no período selecionado.
                    </p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Período atual: {{ $period['start_date']->format('d/m/Y') }} até {{ $period['end_date']->format('d/m/Y') }}
                    </p>
                </div>

                <form wire:submit="applyFilters" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] xl:min-w-[520px]">
                    <label class="space-y-1">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Data inicial</span>
                        <input
                            type="date"
                            wire:model="startDate"
                            class="w-full rounded-lg border-gray-300 bg-white text-sm text-gray-950 shadow-sm transition focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                        >
                        @error('startDate')
                            <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="space-y-1">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Data final</span>
                        <input
                            type="date"
                            wire:model="endDate"
                            class="w-full rounded-lg border-gray-300 bg-white text-sm text-gray-950 shadow-sm transition focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                        >
                        @error('endDate')
                            <span class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</span>
                        @enderror
                    </label>

                    <button
                        type="submit"
                        class="self-end rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900"
                    >
                        Aplicar
                    </button>
                </form>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Distribuições executadas</p>
                <p class="mt-2 text-3xl font-semibold text-gray-950 dark:text-white">{{ $summary['total_runs'] }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Registros no período</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Diferença média</p>
                <p class="mt-2 text-3xl font-semibold text-gray-950 dark:text-white">
                    {{ number_format((float) $summary['average_difference'], 2, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Quanto menor, mais equilibrado</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Melhor equilíbrio</p>
                <p class="mt-2 text-3xl font-semibold text-gray-950 dark:text-white">{{ $summary['best_difference'] ?? '-' }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Menor diferença encontrada</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Pior equilíbrio</p>
                <p class="mt-2 text-3xl font-semibold text-gray-950 dark:text-white">{{ $summary['worst_difference'] ?? '-' }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Maior diferença encontrada</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Tendência</p>
                <div class="mt-2 inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $trendClasses }}">
                    {{ $trendLabel }}
                </div>
                <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ $trendText }}</p>
            </div>
        </section>

        <section class="grid gap-4 xl:grid-cols-[1.5fr_1fr]">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Diferença entre boxes ao longo do tempo</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">A linha mostra a diferença de produtividade entre o maior e o menor box em cada execução.</p>
                    </div>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ count($series) }} pontos</span>
                </div>

                @if($hasData)
                    <div class="mt-6 rounded-lg border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-950/50">
                        <svg viewBox="0 0 100 48" class="h-64 w-full overflow-visible" preserveAspectRatio="none" role="img" aria-label="Tendência da diferença entre boxes">
                            <line x1="0" y1="8" x2="100" y2="8" stroke="currentColor" class="text-gray-200 dark:text-gray-800" stroke-width="0.25" />
                            <line x1="0" y1="25" x2="100" y2="25" stroke="currentColor" class="text-gray-200 dark:text-gray-800" stroke-width="0.25" />
                            <line x1="0" y1="42" x2="100" y2="42" stroke="currentColor" class="text-gray-200 dark:text-gray-800" stroke-width="0.25" />
                            <polyline
                                points="{{ $this->chartPoints($series) }}"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                vector-effect="non-scaling-stroke"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="text-cyan-500"
                            />
                        </svg>

                        <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach(array_slice($series, -4) as $point)
                                <div class="rounded-lg bg-white p-3 text-sm shadow-sm dark:bg-gray-900">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $point['executed_at']?->format('d/m/Y H:i') }}</p>
                                    <p class="mt-1 font-semibold text-gray-950 dark:text-white">Diferença {{ $point['difference'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="mt-6 rounded-lg border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                        <p class="font-semibold text-gray-950 dark:text-white">Sem execuções no período</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Ajuste o filtro de datas para visualizar a tendência.</p>
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Resumo da tendência</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Comparação entre a primeira e a última execução do período.</p>

                <dl class="mt-5 grid grid-cols-2 gap-4">
                    <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-950/50">
                        <dt class="text-xs text-gray-500 dark:text-gray-400">Primeira diferença</dt>
                        <dd class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $trend['first_difference'] ?? '-' }}</dd>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-950/50">
                        <dt class="text-xs text-gray-500 dark:text-gray-400">Última diferença</dt>
                        <dd class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $trend['last_difference'] ?? '-' }}</dd>
                    </div>
                    <div class="col-span-2 rounded-lg bg-gray-50 p-4 dark:bg-gray-950/50">
                        <dt class="text-xs text-gray-500 dark:text-gray-400">Variação</dt>
                        <dd class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">
                            {{ $trend['variation'] === null ? '-' : (($trend['variation'] > 0 ? '+' : '').$trend['variation']) }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-5 rounded-lg border p-4 text-sm leading-6 {{ $trendClasses }}">
                    {{ $trendText }}
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Colaboradores mais frequentes</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Ranking calculado pelas alocações registradas no período.</p>
                </div>
            </div>

            @if(count($employees) > 0)
                <div class="mt-5 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                    <table class="min-w-[760px] w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500 dark:bg-gray-950/50 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">Colaborador</th>
                                <th class="px-4 py-3 text-right">Participações</th>
                                <th class="px-4 py-3 text-right">Participação</th>
                                <th class="px-4 py-3 text-right">Prod. média</th>
                                <th class="px-4 py-3 text-right">Última participação</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($employees as $employee)
                                <tr class="bg-white dark:bg-gray-900">
                                    <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">{{ $employee['name'] }}</td>
                                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-200">{{ $employee['participations'] }}</td>
                                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-200">{{ number_format($employee['participation_rate'], 1, ',', '.') }}%</td>
                                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-200">{{ number_format($employee['average_productivity'], 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ $employee['last_participation']?->format('d/m/Y H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="mt-5 rounded-lg border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                    <p class="font-semibold text-gray-950 dark:text-white">Nenhum colaborador alocado no período</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">O ranking aparecerá quando houver distribuições com alocações registradas.</p>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
