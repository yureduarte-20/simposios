<div class="space-y-6">
    <div class="flex flex-col gap-4 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Meus Trabalhos</h2>
            <p class="mt-1 text-sm text-ink-muted">Acesse um trabalho para registrar ou consultar sua avaliação.</p>
        </div>
        <p class="text-sm font-medium text-ink tabular-nums" role="status">
            {{ $completedWorks }} de {{ $totalWorks }} trabalhos avaliados
        </p>
    </div>

    <x-input
        wire:model.live.debounce.300ms="search"
        id="my-works-search"
        name="search"
        type="search"
        label="Buscar trabalho"
        placeholder="Título, código ou local"
    />

    @if ($symposia->isEmpty())
        @if ($hasSearch)
            <x-empty-state
                title="Nenhum trabalho encontrado"
                description="Ajuste a busca para localizar um trabalho atribuído a você."
            />
        @else
            <x-empty-state
                title="Nenhum trabalho foi atribuído a você ainda"
                description="Procure a coordenação do simpósio para confirmar sua distribuição."
            />
        @endif
    @else
        <div class="space-y-8">
            @foreach ($symposia as $group)
                <section aria-labelledby="symposium-{{ $group['symposium']->id }}">
                    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2 border-b border-line pb-2">
                        <h3 id="symposium-{{ $group['symposium']->id }}" class="font-display text-xl font-semibold text-ink">
                            {{ $group['symposium']->name }}
                        </h3>
                        <span class="text-sm text-ink-muted">Edição {{ $group['symposium']->edition }}</span>
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach ($group['assignments'] as $assignment)
                            @php($work = $assignment->work)
                            <li wire:key="my-work-{{ $assignment->id }}">
                                <a
                                    href="{{ route('evaluation.show', $work) }}"
                                    class="flex min-h-16 flex-col justify-center gap-2 py-3 focus-visible:rounded-md sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                                >
                                    <span class="min-w-0">
                                        <span class="block text-xs font-medium text-ink-muted">
                                            {{ $work->code ?: 'Trabalho' }}
                                        </span>
                                        <span class="mt-0.5 block font-medium leading-snug text-ink">{{ $work->title }}</span>
                                        <span class="mt-0.5 block text-sm text-ink-muted">{{ $work->presenter_names }}</span>
                                        @if ($work->location || $work->schedule)
                                            <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                                                @if ($work->location)
                                                    <span>Local: {{ $work->location }}</span>
                                                @endif
                                                @if ($work->schedule)
                                                    <span class="tabular-nums">Horário: {{ $work->schedule }}</span>
                                                @endif
                                            </span>
                                        @endif
                                    </span>
                                    <span class="shrink-0">
                                        @if ($assignment->evaluation)
                                            <x-badge variant="success">Avaliado — Nota {{ \App\Support\Decimal::format($assignment->evaluation->total_score) }}</x-badge>
                                        @else
                                            <x-badge variant="accent">Pendente</x-badge>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</div>
