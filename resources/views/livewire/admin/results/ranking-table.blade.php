<section class="space-y-6">
    @if ($rankingGroups->isEmpty())
        <div class="rounded-xl border border-card-line bg-card shadow-xs">
            <div class="border-b border-line px-5 py-4">
                <h2 class="font-display text-lg font-semibold text-ink">Ranking de trabalhos</h2>
            </div>
            <p class="px-5 py-6 text-sm text-ink-muted">Nenhum trabalho ativo cadastrado neste simpósio.</p>
        </div>
    @else
        @foreach ($rankingGroups as $group)
            <article wire:key="ranking-group-{{ md5($group['key']) }}" class="rounded-xl border border-card-line bg-card shadow-xs">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="font-display text-lg font-semibold text-ink">{{ $group['label'] }}</h2>
                        <x-badge :variant="$group['isEmptyType'] ? 'neutral' : 'brand'" class="tabular-nums">
                            {{ $group['results']->count() }} {{ $group['results']->count() === 1 ? 'trabalho' : 'trabalhos' }}
                        </x-badge>
                    </div>
                </header>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left text-sm">
                        <thead class="bg-canvas text-ink-muted">
                            <tr>
                                <th class="px-4 py-3 font-medium">Posição</th>
                                <th class="px-4 py-3 font-medium">Trabalho</th>
                                <th class="px-4 py-3 font-medium">Apresentador</th>
                                <th class="px-4 py-3 text-right font-medium">Avaliações</th>
                                <th class="px-4 py-3 text-right font-medium">Nota final</th>
                                <th class="px-4 py-3 print:hidden"><span class="sr-only">Detalhes</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($group['results'] as $result)
                                <tr wire:key="ranking-work-{{ $result->work->id }}" class="break-inside-avoid">
                                    <td class="px-4 py-4 font-semibold tabular-nums">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span>{{ $result->position !== null ? $result->position.'º' : '—' }}</span>
                                            @if ($result->isTied)
                                                <x-badge variant="accent">Empate</x-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <th scope="row" class="px-4 py-4 font-medium text-ink">
                                        <a href="{{ route('admin.symposia.works.show', [$symposium, $result->work]) }}" class="hover:text-brand-700 hover:underline">{{ $result->work->title }}</a>
                                        @if ($result->work->code)
                                            <span class="mt-1 block text-xs font-normal text-ink-muted">{{ $result->work->code }}</span>
                                        @endif
                                    </th>
                                    <td class="px-4 py-4 text-ink-muted">{{ $result->presenterNames ?: '—' }}</td>
                                    <td class="px-4 py-4 text-right tabular-nums">{{ $result->receivedCount }}/{{ $result->expectedCount }}</td>
                                    <td class="px-4 py-4 text-right font-semibold tabular-nums">{{ $result->finalScore ? $formatScore($result->finalScore) : 'Aguardando avaliação' }}</td>
                                    <td class="px-4 py-4 text-right print:hidden">
                                        @if ($result->evaluations !== [])
                                            <button type="button" wire:click="toggle({{ $result->work->id }})" aria-controls="ranking-details-{{ $result->work->id }}" aria-expanded="{{ isset($expanded[$result->work->id]) ? 'true' : 'false' }}" class="inline-flex min-h-11 items-center rounded-lg border border-line px-3 py-2 text-xs font-medium text-ink">
                                                {{ isset($expanded[$result->work->id]) ? 'Ocultar notas' : 'Ver notas' }}
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                                @if (isset($expanded[$result->work->id]))
                                    <tr wire:key="ranking-details-row-{{ $result->work->id }}" id="ranking-details-{{ $result->work->id }}" class="break-inside-avoid bg-canvas/60">
                                        <td colspan="6" class="px-4 py-4">
                                            <h3 class="font-semibold text-ink">Detalhamento das avaliações — {{ $result->work->title }}</h3>
                                            <div class="mt-3 grid gap-3 lg:grid-cols-2">
                                                @foreach ($result->evaluations as $evaluationIndex => $evaluation)
                                                    <article wire:key="evaluation-detail-{{ $result->work->id }}-{{ $evaluationIndex }}" class="break-inside-avoid rounded-lg border border-line bg-card p-4">
                                                        <div class="flex flex-wrap justify-between gap-2">
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                <h4 class="font-semibold text-ink">{{ $evaluation['evaluator'] }}</h4>
                                                                @if ($evaluation['is_self_assigned'])
                                                                    <x-badge variant="accent">Auto-atribuído</x-badge>
                                                                @endif
                                                            </div>
                                                            <span class="font-semibold tabular-nums">{{ $formatScore($evaluation['total']) }}</span>
                                                        </div>
                                                        <dl class="mt-3 space-y-2 text-sm">
                                                            @foreach ($evaluation['scores'] as $score)
                                                                <div wire:key="score-{{ $evaluationIndex }}-{{ $loop->index }}" class="flex justify-between gap-4">
                                                                    <dt class="text-ink-muted">{{ $score['criterion'] }}</dt>
                                                                    <dd class="font-medium tabular-nums">{{ $formatScore($score['score']) }}</dd>
                                                                </div>
                                                            @endforeach
                                                        </dl>
                                                        @if ($evaluation['comments'])
                                                            <p class="mt-3 border-t border-line pt-3 text-sm text-ink-muted"><span class="font-medium text-ink">Observações:</span> {{ $evaluation['comments'] }}</p>
                                                        @endif
                                                    </article>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @endforeach
    @endif
</section>
