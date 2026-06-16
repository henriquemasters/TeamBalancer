<x-filament-panels::page>
    @php
        $isSuccessful = $distributionRun->status === 'success';
        $statusClasses = $isSuccessful
            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300'
            : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300';

        $balanceClasses = match ($balanceStatus) {
            'balanced' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
            'attention' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
            default => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
        };
        $justificationClasses = match ($justification['tone'] ?? 'attention') {
            'balanced' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
            'review' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
            default => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
        };
        $aiStatusClasses = match ($aiStatus['tone'] ?? 'gray') {
            'balanced' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
            'attention' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
            'review' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
            default => 'border-gray-200 bg-gray-50 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200',
        };

        $hasAssignments = $boxSummaries->isNotEmpty();
    @endphp

    <div class="space-y-6">
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="grid gap-0 lg:grid-cols-[1fr_360px]">
                <div class="space-y-4 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                            {{ $statusLabel }}
                        </span>
                        <span class="text-sm text-gray-500 dark:text-gray-400">
                            Executada em {{ $distributionRun->executed_at?->format('d/m/Y H:i') ?? 'data nao informada' }}
                        </span>
                    </div>

                    <div>
                        <h2 class="text-2xl font-semibold tracking-normal text-gray-950 dark:text-white">
                            Distribuicao #{{ $distributionRun->id }}
                        </h2>
                        <p class="mt-2 max-w-3xl text-sm leading-6 text-gray-600 dark:text-gray-300">
                            {{ filled($distributionRun->message) ? $distributionRun->message : 'Execucao registrada sem mensagem adicional.' }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-gray-200 bg-gray-50 p-5 dark:border-gray-800 dark:bg-gray-950/40 lg:border-l lg:border-t-0">
                    <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Leitura rapida</p>
                    <dl class="mt-4 grid grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Boxes</dt>
                            <dd class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $boxCount }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Colaboradores</dt>
                            <dd class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ $distributionRun->total_employees }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Equilibrio</dt>
                            <dd class="mt-2 inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $balanceClasses }}">
                                {{ $balanceLabel }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Produtividade total</p>
                <p class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ $distributionRun->total_productivity }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Soma de todos os colaboradores alocados</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Media por box</p>
                <p class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">
                    {{ number_format((float) $distributionRun->average_productivity, 2, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Referencia para comparar os boxes</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Diferenca</p>
                <p class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ $distributionRun->productivity_difference }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Distancia entre maior e menor box</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Tentativas usadas</p>
                <p class="mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ $distributionRun->attempts_used }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Esforco de busca ate chegar no resultado</p>
            </div>
        </section>

        @if(auth()->user()?->hasManagementAccess())
            <section
                x-data="{ open: false }"
                class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900"
            >
            <button
                type="button"
                class="flex w-full flex-col gap-3 p-5 text-left sm:flex-row sm:items-center sm:justify-between"
                x-on:click="open = ! open"
                x-bind:aria-expanded="open.toString()"
            >
                <span>
                    <span class="block text-lg font-semibold text-gray-950 dark:text-white">Telemetria da execucao</span>
                    <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">
                        {{ strtoupper((string) ($distributionRun->solver_driver ?: 'php')) }}
                        · {{ (int) $distributionRun->candidate_groups_tested }} candidato(s)
                        · {{ $distributionRun->execution_duration_ms !== null ? number_format((int) $distributionRun->execution_duration_ms / 1000, 2, ',', '.') . 's' : 'tempo n/a' }}
                    </span>
                </span>

                <span class="flex flex-wrap items-center gap-2">
                    @if($distributionRun->stopped_by_time_budget)
                        <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                            Parou antes do limite do PHP
                        </span>
                    @endif
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-300">
                        <svg class="h-4 w-4 transition-transform" x-bind:class="{ 'rotate-180': open }" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </span>
                </span>
            </button>

            <dl
                x-show="open"
                x-collapse
                class="grid gap-4 border-t border-gray-100 p-5 pt-4 dark:border-gray-800 sm:grid-cols-2 xl:grid-cols-4"
            >
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Modo</dt>
                    <dd class="mt-1 font-semibold text-gray-950 dark:text-white">
                        {{ $distributionRun->distribution_mode === 'automatic' ? 'Automatico' : 'Manual' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Solver</dt>
                    <dd class="mt-1 font-semibold text-gray-950 dark:text-white">
                        {{ strtoupper((string) ($distributionRun->solver_driver ?: 'php')) }}
                        @if($distributionRun->solver_used_fallback)
                            <span class="text-xs font-medium text-amber-600 dark:text-amber-300">com fallback</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Status do solver</dt>
                    <dd class="mt-1 font-semibold text-gray-950 dark:text-white">{{ $distributionRun->solver_status ?: 'n/a' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Candidatos testados</dt>
                    <dd class="mt-1 font-semibold text-gray-950 dark:text-white">{{ (int) $distributionRun->candidate_groups_tested }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Tempo total</dt>
                    <dd class="mt-1 font-semibold text-gray-950 dark:text-white">
                        {{ $distributionRun->execution_duration_ms !== null ? number_format((int) $distributionRun->execution_duration_ms / 1000, 2, ',', '.') . 's' : 'n/a' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Tempo no solver</dt>
                    <dd class="mt-1 font-semibold text-gray-950 dark:text-white">
                        {{ $distributionRun->solver_duration_ms !== null ? number_format((int) $distributionRun->solver_duration_ms / 1000, 2, ',', '.') . 's' : 'n/a' }}
                    </dd>
                </div>
            </dl>
            </section>
        @endif

        <section class="rounded-xl border border-blue-200 bg-blue-50 p-5 shadow-sm dark:border-blue-500/30 dark:bg-blue-500/10">
            <div class="max-w-4xl">
                <div class="flex flex-wrap items-center gap-3">
                    <p class="text-sm font-semibold text-blue-900 dark:text-blue-100">{{ $justification['title'] }}</p>
                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $justificationClasses }}">
                        {{ $justification['label'] ?? $balanceLabel }}
                    </span>
                    @if($aiStatus['visible'])
                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $aiStatusClasses }}">
                            {{ $aiStatus['label'] }}
                        </span>
                    @endif
                </div>
                <p class="mt-2 text-sm leading-6 text-blue-800 dark:text-blue-100/90">
                    {{ $justification['body'] }}
                </p>
                @if($aiStatus['visible'])
                    <p class="mt-2 text-xs leading-5 text-blue-700 dark:text-blue-100/80">
                        {{ $aiStatus['body'] }}
                    </p>
                @endif

                @if(! empty($justification['items']))
                    <ul class="mt-4 space-y-2 text-sm leading-6 text-blue-900 dark:text-blue-50">
                        @foreach($justification['items'] as $item)
                            <li class="flex gap-2">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-500 dark:bg-blue-300"></span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-950 dark:text-white">Equilibrio entre boxes</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Maior box com {{ $distributionRun->max_box_productivity }} pontos, menor box com {{ $distributionRun->min_box_productivity }} pontos.
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-3 text-right sm:min-w-96">
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Menor</p>
                        <p class="font-semibold text-gray-950 dark:text-white">{{ $distributionRun->min_box_productivity }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Media</p>
                        <p class="font-semibold text-gray-950 dark:text-white">{{ number_format((float) $distributionRun->average_productivity, 2, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Maior</p>
                        <p class="font-semibold text-gray-950 dark:text-white">{{ $distributionRun->max_box_productivity }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <div class="mb-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs font-medium text-gray-600 dark:text-gray-300">
                        Escala da diferenca entre o maior e o menor box
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        0-2 equilibrada · 3-5 atencao · 6+ revisar
                    </p>
                </div>

                <div class="relative pt-6">
                    <div
                        class="absolute top-0 -translate-x-1/2 rounded-full border px-2 py-0.5 text-xs font-semibold {{ $balanceClasses }}"
                        style="left: {{ $balanceScalePercent }}%"
                    >
                        Dif. {{ $distributionRun->productivity_difference }}
                    </div>

                    <div class="grid h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800" style="grid-template-columns: 33.333% 50% 16.667%;">
                        <div class="bg-emerald-500"></div>
                        <div class="bg-amber-500"></div>
                        <div class="bg-rose-500"></div>
                    </div>

                    <div
                        class="mt-1 h-3 w-px -translate-x-1/2 bg-gray-900 dark:bg-white"
                        style="margin-left: {{ $balanceScalePercent }}%"
                    ></div>
                </div>

                <div class="mt-2 grid grid-cols-3 gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <span>0 pontos</span>
                    <span class="text-center">3-5 pontos</span>
                    <span class="text-right">{{ $balanceScaleMaximum }}+ pontos</span>
                </div>
            </div>
        </section>

        @if($hasAssignments)
            <section class="space-y-3">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Alocacao por box</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Colaboradores ordenados por produtividade dentro de cada box.</p>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $boxCount }} boxes gerados</p>
                </div>

                <div class="grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
                    @foreach($boxSummaries as $box)
                        <article class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <header class="border-b border-gray-100 p-4 dark:border-gray-800">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="font-semibold text-gray-950 dark:text-white">Box {{ $box['number'] }}</h4>

                                            @if($box['isHighest'])
                                                <span class="rounded-full border border-cyan-200 bg-cyan-50 px-2 py-0.5 text-xs font-medium text-cyan-700 dark:border-cyan-500/30 dark:bg-cyan-500/10 dark:text-cyan-300">
                                                    Maior total
                                                </span>
                                            @endif

                                            @if($box['isLowest'])
                                                <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                                    Menor total
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $box['employeeCount'] }} colaboradores
                                        </p>
                                    </div>

                                    <div class="text-right">
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Total</p>
                                        <p class="text-xl font-semibold text-gray-950 dark:text-white">{{ $box['totalProductivity'] }}</p>
                                    </div>
                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-3 rounded-lg bg-gray-50 p-3 dark:bg-gray-950/50">
                                    <div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Media do box</p>
                                        <p class="font-semibold text-gray-950 dark:text-white">
                                            {{ number_format((float) $box['averageProductivity'], 2, ',', '.') }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Distancia da media geral</p>
                                        <p class="font-semibold text-gray-950 dark:text-white">
                                            {{ number_format((float) ($box['totalProductivity'] - $distributionRun->average_productivity), 2, ',', '.') }}
                                        </p>
                                    </div>
                                </div>
                            </header>

                            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($box['assignments'] as $assignment)
                                    <div class="flex items-center justify-between gap-3 p-4">
                                        <p class="min-w-0 text-sm font-medium text-gray-900 dark:text-white">
                                            <span class="block truncate">{{ $assignment->employee?->name ?? 'Colaborador removido' }}</span>
                                        </p>
                                        <span class="shrink-0 rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200">
                                            {{ $assignment->productivity_snapshot }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @else
            <section class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <p class="text-base font-semibold text-gray-950 dark:text-white">Nenhuma alocacao registrada</p>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Esta execucao nao possui colaboradores vinculados aos boxes. Verifique a mensagem da execucao para entender o motivo.
                </p>
            </section>
        @endif
    </div>
</x-filament-panels::page>
