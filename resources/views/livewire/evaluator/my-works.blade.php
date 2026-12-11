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

    @if (! $hasLinkedSymposia)
        <x-empty-state
            title="Nenhum simpósio ativo vinculado"
            description="Você ainda não está vinculado a nenhum simpósio ativo. Procure a coordenação do evento."
        />
    @else
        <x-input
            wire:model.live.debounce.300ms="search"
            id="my-works-search"
            name="search"
            type="search"
            label="Buscar trabalho"
            placeholder="Título, código ou local"
        />

        <div class="border-b border-line" role="tablist" aria-label="Listagem de trabalhos por vínculo">
            <div class="-mb-px flex gap-2 sm:gap-4">
                <button
                    type="button"
                    role="tab"
                    id="tab-assigned"
                    aria-selected="{{ $tab === 'assigned' ? 'true' : 'false' }}"
                    aria-controls="panel-assigned"
                    wire:click="setTab('assigned')"
                    wire:loading.attr="disabled"
                    wire:target="setTab"
                    @class([
                        'inline-flex min-h-11 items-center gap-2 border-b-2 px-2 py-2.5 text-sm font-medium transition-colors disabled:opacity-70',
                        'border-brand-600 text-brand-700' => $tab === 'assigned',
                        'border-transparent text-ink-muted hover:border-line hover:text-ink' => $tab !== 'assigned',
                    ])
                >
                    <svg wire:loading wire:target="setTab('assigned')" class="size-4 animate-spin text-brand-700" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" />
                    </svg>
                    <span>Atribuídos a mim</span>
                    <x-badge :variant="$tab === 'assigned' ? 'brand' : 'neutral'" class="tabular-nums">{{ $totalWorks }}</x-badge>
                </button>

                <button
                    type="button"
                    role="tab"
                    id="tab-unassigned"
                    aria-selected="{{ $tab === 'unassigned' ? 'true' : 'false' }}"
                    aria-controls="panel-unassigned"
                    wire:click="setTab('unassigned')"
                    wire:loading.attr="disabled"
                    wire:target="setTab"
                    @class([
                        'inline-flex min-h-11 items-center gap-2 border-b-2 px-2 py-2.5 text-sm font-medium transition-colors disabled:opacity-70',
                        'border-brand-600 text-brand-700' => $tab === 'unassigned',
                        'border-transparent text-ink-muted hover:border-line hover:text-ink' => $tab !== 'unassigned',
                    ])
                >
                    <svg wire:loading wire:target="setTab('unassigned')" class="size-4 animate-spin text-brand-700" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" />
                    </svg>
                    <span>Não atribuídos</span>
                    <x-badge :variant="$tab === 'unassigned' ? 'brand' : 'neutral'" class="tabular-nums">{{ $unassignedCount }}</x-badge>
                </button>
            </div>
        </div>

        @php($activeGroups = $tab === 'assigned' ? $assignedGroups : $unassignedGroups)

        <div
            role="tabpanel"
            id="{{ $tab === 'assigned' ? 'panel-assigned' : 'panel-unassigned' }}"
            aria-labelledby="{{ $tab === 'assigned' ? 'tab-assigned' : 'tab-unassigned' }}"
            class="relative space-y-4"
        >
            <div
                wire:loading.flex
                wire:target="setTab, search"
                role="status"
                aria-live="polite"
                class="items-center gap-2.5 rounded-lg border border-line bg-card px-4 py-3 text-sm font-medium text-ink shadow-xs"
            >
                <svg class="size-4 shrink-0 animate-spin text-brand-700" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" />
                </svg>
                <span>Carregando trabalhos…</span>
            </div>

            <div wire:loading.class="pointer-events-none opacity-50 transition-opacity" wire:target="setTab, search">
            @if ($tab === 'unassigned')
                <x-alert type="warning" :title="false" :dismissible="false" class="mb-4 font-bold">
                    Atenção: só escolha um trabalho no qual você não foi atribuído se o organizador autorizar.
                </x-alert>
            @endif
            @if ($activeGroups->isEmpty())
                @if ($hasSearch)
                    <x-empty-state
                        title="Nenhum trabalho encontrado"
                        description="Ajuste a busca para localizar um trabalho nesta aba."
                    />
                @elseif ($tab === 'assigned')
                    <x-empty-state
                        title="Nenhum trabalho foi atribuído a você ainda"
                        description="Procure a coordenação do simpósio ou confira a aba Não atribuídos."
                    />
                @else
                    <x-empty-state
                        title="Nenhum trabalho disponível nesta aba"
                        description="Todos os trabalhos dos simpósios vinculados já estão atribuídos a você."
                    />
                @endif
            @else
                <div class="space-y-8">
                    @foreach ($activeGroups as $group)
                        <section aria-labelledby="symposium-{{ $tab }}-{{ $group['symposium']->id }}">
                            <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2 border-b border-line pb-2">
                                <h3 id="symposium-{{ $tab }}-{{ $group['symposium']->id }}" class="font-display text-xl font-semibold text-ink">
                                    {{ $group['symposium']->name }}
                                </h3>
                                <span class="text-sm text-ink-muted">Edição {{ $group['symposium']->edition }}</span>
                            </div>
                            <ul class="divide-y divide-line">
                                @foreach ($group['items'] as $item)
                                    @php($work = $item['work'])
                                    @php($assignment = $item['assignment'])
                                    <li wire:key="work-{{ $tab }}-{{ $work->id }}">
                                        <a
                                            href="{{ route('evaluation.show', $work) }}"
                                            @class([
                                                'flex min-h-16 flex-col justify-center gap-2 py-3 focus-visible:rounded-md sm:flex-row sm:items-center sm:justify-between sm:gap-4',
                                                'opacity-75' => $work->isAbsent(),
                                            ])
                                        >
                                            <span class="min-w-0">
                                                <span class="flex flex-wrap items-center gap-2 text-xs font-medium text-ink-muted">
                                                    <span>{{ $work->code ?: 'Trabalho' }}</span>
                                                    <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                                                        {{ $work->normalizedPresentationType() ?? 'Não informada' }}
                                                    </x-badge>
                                                </span>
                                                <span class="mt-0.5 block font-medium leading-snug text-ink">{{ $work->title }}</span>
                                                <span class="mt-0.5 block text-sm text-ink-muted">{{ $work->presenter_names }}</span>
                                                <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                                                    @if ($work->location)
                                                        <span>Local: {{ $work->location }}</span>
                                                    @endif
                                                    @if ($work->schedule)
                                                        <span class="tabular-nums">Horário: {{ $work->schedule->format('d/m/Y H:i') }}</span>
                                                    @endif
                                                    <span class="font-bold text-ink tabular-nums">
                                                        {{ $work->completed_evaluations_count }} {{ $work->completed_evaluations_count === 1 ? 'avaliação realizada' : 'avaliações realizadas' }}
                                                    </span>
                                                </span>
                                            </span>
                                            <span class="shrink-0">
                                                @if ($work->isAbsent())
                                                    <x-badge variant="danger">Ausente</x-badge>
                                                @elseif ($assignment === null)
                                                    <x-badge variant="neutral">Não atribuído</x-badge>
                                                @elseif ($assignment->evaluation)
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
        </div>
    @endif
</div>
