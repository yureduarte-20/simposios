<div class="space-y-8 print:space-y-6">
    <div class="hidden border-b-2 border-ink pb-4 print:block">
        <p class="text-sm font-semibold uppercase tracking-wide text-ink-muted">Relatório oficial de avaliações</p>
        <h1 class="mt-1 font-display text-2xl font-semibold text-ink">{{ $symposium->name }}</h1>
        <p class="mt-1 text-sm text-ink-muted">Edição {{ $symposium->edition }}</p>
    </div>

    @if ($rankingGroups->isEmpty() && $absentWorks->isEmpty())
        <x-empty-state title="Nenhum trabalho cadastrado" description="Este simpósio ainda não possui trabalhos para incluir no relatório." />
    @else
        @foreach ($rankingGroups as $groupIndex => $group)
            <section
                wire:key="score-report-group-{{ md5($group['key']) }}"
                aria-labelledby="score-report-group-title-{{ md5($group['key']) }}"
                @class([
                    'space-y-6 print:space-y-4',
                    'print:break-before-page' => $groupIndex > 0,
                ])
            >
                <header class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-card-line border-s-4 border-s-brand-600 bg-canvas px-4 py-3 print:rounded-none print:border-0 print:border-b-2 print:border-ink print:bg-transparent print:px-0 print:pb-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Modalidade de apresentação</p>
                        <h2 id="score-report-group-title-{{ md5($group['key']) }}" class="mt-0.5 font-display text-xl font-semibold text-ink">
                            {{ $group['label'] }}
                        </h2>
                    </div>
                    <x-badge :variant="$group['isEmptyType'] ? 'neutral' : 'brand'" class="tabular-nums">
                        {{ $group['results']->count() }} {{ $group['results']->count() === 1 ? 'trabalho' : 'trabalhos' }}
                    </x-badge>
                </header>

                <div class="space-y-6 print:space-y-4">
                    @foreach ($group['results'] as $result)
                        <article wire:key="score-report-work-{{ $result->work->id }}" class="break-inside-avoid border-b border-line pb-6 print:pb-4">
                            <header class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">
                                            Posição {{ $result->position !== null ? $result->position.'º' : '—' }}
                                            @if ($result->work->code) · {{ $result->work->code }} @endif
                                        </p>
                                        @if ($result->isTied)
                                            <x-badge variant="accent">Empate</x-badge>
                                        @endif
                                    </div>
                                    <h3 class="mt-1 font-display text-xl font-semibold leading-snug text-ink">{{ $result->work->title }}</h3>
                                    <p class="mt-2 text-sm leading-relaxed text-ink-muted"><span class="font-semibold text-ink">Autores:</span> {{ $result->work->presenters->pluck('name')->implode(', ') ?: 'Não informados' }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-muted">Nota final</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-ink">{{ $result->finalScore ? $formatScore($result->finalScore) : 'Aguardando avaliação' }}</p>
                                    <p class="mt-1 text-xs tabular-nums text-ink-muted">{{ $result->receivedCount }}/{{ $result->expectedCount }} avaliações</p>
                                </div>
                            </header>

                            @if ($result->evaluations === [])
                                <p class="mt-4 border-l-2 border-line pl-3 text-sm text-ink-muted">Nenhuma avaliação foi concluída para este trabalho.</p>
                            @else
                                <div class="mt-4 overflow-x-auto">
                                    <table class="min-w-full border-collapse text-left text-sm print:text-xs">
                                        <thead>
                                            <tr class="border-y border-line bg-canvas print:bg-transparent">
                                                <th scope="col" class="px-3 py-2 font-semibold text-ink">Avaliador / critério</th>
                                                <th scope="col" class="px-3 py-2 text-right font-semibold text-ink">Nota</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($result->evaluations as $evaluationIndex => $evaluation)
                                                <tr wire:key="score-report-evaluator-{{ $result->work->id }}-{{ $evaluationIndex }}" class="break-inside-avoid border-b border-line bg-canvas/50 print:bg-transparent">
                                                    <th scope="rowgroup" colspan="2" class="px-3 py-2 text-left font-semibold text-ink">
                                                        {{ $evaluation['evaluator'] }}
                                                        @if ($evaluation['is_self_assigned'])
                                                            <x-badge variant="accent" class="ms-2">Auto-atribuído</x-badge>
                                                        @endif
                                                        <span class="float-right tabular-nums">Total: {{ $formatScore($evaluation['total']) }}</span>
                                                    </th>
                                                </tr>
                                                @foreach ($evaluation['scores'] as $scoreIndex => $score)
                                                    <tr wire:key="score-report-score-{{ $result->work->id }}-{{ $evaluationIndex }}-{{ $scoreIndex }}" class="break-inside-avoid border-b border-line">
                                                        <th scope="row" class="px-3 py-1.5 pl-6 font-normal text-ink-muted">{{ $score['criterion'] }}</th>
                                                        <td class="px-3 py-1.5 text-right tabular-nums text-ink">{{ $formatScore($score['score']) }}</td>
                                                    </tr>
                                                @endforeach
                                                @if ($evaluation['comments'])
                                                    <tr wire:key="score-report-comment-{{ $result->work->id }}-{{ $evaluationIndex }}" class="break-inside-avoid">
                                                        <td colspan="2" class="px-3 py-2 text-sm leading-relaxed text-ink-muted print:text-xs"><span class="font-semibold text-ink">Observações:</span> {{ $evaluation['comments'] }}</td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach

        @if ($absentWorks->isNotEmpty())
            <section
                aria-labelledby="score-report-absent-title"
                @class([
                    'space-y-4 print:space-y-3',
                    'print:break-before-page' => $rankingGroups->isNotEmpty(),
                ])
            >
                <header class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-card-line border-s-4 border-s-danger bg-canvas px-4 py-3 print:rounded-none print:border-0 print:border-b-2 print:border-ink print:bg-transparent print:px-0 print:pb-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Ocorrências</p>
                        <h2 id="score-report-absent-title" class="mt-0.5 font-display text-xl font-semibold text-ink">
                            Trabalhos ausentes
                        </h2>
                        <p class="text-xs text-ink-muted">Fora do ranking e do cálculo de progresso</p>
                    </div>
                    <x-badge variant="danger" class="tabular-nums">
                        {{ $absentWorks->count() }} {{ $absentWorks->count() === 1 ? 'ausente' : 'ausentes' }}
                    </x-badge>
                </header>

                <div class="divide-y divide-line">
                    @foreach ($absentWorks as $absentWork)
                        <article wire:key="score-report-absent-{{ $absentWork->id }}" class="break-inside-avoid flex flex-wrap items-start justify-between gap-4 py-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">
                                        {{ $absentWork->code ?: 'Sem código' }}
                                    </p>
                                    <x-badge :variant="$absentWork->normalizedPresentationType() ? 'brand' : 'neutral'">
                                        {{ $absentWork->normalizedPresentationType() ?? 'Não informada' }}
                                    </x-badge>
                                </div>
                                <h3 class="mt-1 font-display text-lg font-semibold leading-snug text-ink">{{ $absentWork->title }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                                    <span class="font-semibold text-ink">Autores:</span>
                                    {{ $absentWork->presenters->pluck('name')->implode(', ') ?: 'Não informados' }}
                                </p>
                            </div>
                            <x-badge variant="danger" class="shrink-0">Ausente</x-badge>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
