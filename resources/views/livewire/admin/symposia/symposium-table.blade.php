<div class="space-y-4">
    <div class="rounded-xl border border-card-line bg-card p-4 shadow-xs sm:p-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">
            <div class="sm:col-span-8">
                <x-input
                    wire:model.live.debounce.300ms="search"
                    id="symposia-search"
                    name="search"
                    type="search"
                    label="Buscar simpósio"
                    placeholder="Nome ou edição do evento"
                />
            </div>

            <div class="sm:col-span-4">
                <x-select.native
                    wire:model.live="status"
                    id="symposia-status"
                    name="status"
                    label="Status"
                >
                    <option value="">Todos os status</option>
                    @foreach ($statuses as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </x-select.native>
            </div>
        </div>
    </div>

    @if ($symposia->isEmpty())
        @if ($hasFilters)
            <x-empty-state
                title="Nenhum simpósio encontrado"
                description="Nenhum evento corresponde aos filtros informados."
            >
                <x-button color="secondary" wire:click="clearFilters">
                    Limpar filtros
                </x-button>
                <a
                    href="{{ route('admin.symposia.create') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover"
                >
                    Cadastrar simpósio
                </a>
            </x-empty-state>
        @else
            <x-empty-state
                title="Nenhum simpósio cadastrado"
                description="Cadastre o primeiro simpósio para configurar critérios, trabalhos e avaliadores."
            >
                <a
                    href="{{ route('admin.symposia.create') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover"
                >
                    Cadastrar simpósio
                </a>
            </x-empty-state>
        @endif
    @else
        <div class="overflow-hidden rounded-xl border border-card-line bg-card shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-canvas text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3.5 font-medium">Simpósio</th>
                            <th scope="col" class="px-5 py-3.5 font-medium">Período</th>
                            <th scope="col" class="px-5 py-3.5 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3.5 font-medium">Estrutura</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-medium">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($symposia as $symposium)
                            <tr wire:key="symposium-{{ $symposium->id }}" class="hover:bg-canvas/60">
                                <td class="px-5 py-4">
                                    <a
                                        href="{{ route('admin.symposia.show', $symposium) }}"
                                        class="font-medium text-ink hover:text-primary"
                                    >
                                        {{ $symposium->name }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-ink-muted">
                                        Edição {{ $symposium->edition }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-ink-muted tabular-nums">
                                    {{ $symposium->start_date->format('d/m/Y') }} – {{ $symposium->end_date->format('d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <x-badge :variant="$symposium->status->badgeVariant()">
                                        {{ $symposium->status->label() }}
                                    </x-badge>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-ink-muted tabular-nums">
                                    {{ $symposium->criteria_count }} critérios · {{ $symposium->works_count }} trabalhos
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('admin.symposia.show', $symposium) }}"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-canvas"
                                        >
                                            Abrir
                                        </a>

                                        @if (! $symposium->status->isReadOnly())
                                            <a
                                                href="{{ route('admin.symposia.edit', $symposium) }}"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-canvas"
                                            >
                                                Editar
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($symposia->hasPages())
                <div class="border-t border-line px-5 py-3.5">
                    {{ $symposia->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
