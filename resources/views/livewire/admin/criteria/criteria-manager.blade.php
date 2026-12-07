<div class="space-y-6">
    @if ($readOnly)
        <x-alert type="warning" title="Simpósio encerrado" :dismissible="false">
            Este simpósio está encerrado e os critérios estão em modo somente leitura.
        </x-alert>
    @endif

    @error('form')
        <x-alert type="danger" title="Ação não permitida" :dismissible="false">
            {{ $message }}
        </x-alert>
    @enderror

    {{-- Indicador de Orçamento --}}
    <div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display text-lg font-semibold text-ink">
                    Distribuição da pontuação
                </h3>
                <p class="mt-1 text-sm text-ink-muted tabular-nums">
                    {{ \App\Support\Decimal::format($allocated) }} / 10,00 — Restam {{ \App\Support\Decimal::format($remaining) }} pontos
                </p>
            </div>

            @if ($isComplete)
                <x-badge variant="success">Pontuação completa</x-badge>
            @else
                <x-badge variant="accent">Pontuação incompleta</x-badge>
            @endif
        </div>

        <div
            class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-canvas"
            role="progressbar"
            aria-valuenow="{{ $progressPercent }}"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-label="Pontuação distribuída"
        >
            <div
                @class([
                    'h-full rounded-full transition-all duration-300',
                    'bg-success' => $isComplete,
                    'bg-brand-600' => ! $isComplete,
                ])
                style="width: {{ $progressPercent }}%"
            ></div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        @if (! $readOnly)
            {{-- Formulário de Cadastro / Edição --}}
            <div class="lg:col-span-5">
                <div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
                    <h3 class="font-display text-lg font-semibold text-ink">
                        {{ $editingId !== null ? 'Editar critério' : 'Novo critério' }}
                    </h3>
                    <p class="mt-1 text-sm text-ink-muted">
                        Defina o nome e a nota máxima dentro do teto global de 10,00 pontos.
                    </p>

                    <form wire:submit="save" class="mt-5 space-y-4" novalidate>
                        <x-input
                            wire:model="name"
                            id="criterion-name"
                            name="name"
                            label="Nome do critério"
                            placeholder="Ex.: Coerência"
                            required
                        />

                        <x-input
                            wire:model="max_score"
                            id="criterion-max-score"
                            name="max_score"
                            label="Nota máxima"
                            inputmode="decimal"
                            placeholder="Ex.: 2,00"
                            required
                        />

                        <div>
                            <label for="criterion-description" class="mb-2 block text-sm font-medium text-ink">
                                Orientação para o avaliador
                            </label>
                            <textarea
                                wire:model="description"
                                id="criterion-description"
                                name="description"
                                rows="3"
                                placeholder="Descrição opcional do que observar neste critério"
                                @class([
                                    'block w-full rounded-lg border bg-surface px-4 py-3 text-base text-ink placeholder:text-ink-muted/60 focus:outline-none',
                                    'border-danger focus:border-danger focus:ring-danger' => $errors->has('description'),
                                    'border-line focus:border-primary focus:ring-primary' => ! $errors->has('description'),
                                ])
                            ></textarea>
                            @error('description')
                                <p class="mt-2 text-sm font-medium text-danger" role="alert">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                            @if ($editingId !== null)
                                <x-button color="secondary" wire:click="cancelEdit">
                                    Cancelar edição
                                </x-button>
                            @endif

                            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">
                                <span wire:loading.remove wire:target="save">
                                    {{ $editingId !== null ? 'Atualizar critério' : 'Salvar critério' }}
                                </span>
                                <span wire:loading.inline wire:target="save">Salvando...</span>
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Lista de Critérios --}}
        <div @class(['lg:col-span-7' => ! $readOnly, 'lg:col-span-12' => $readOnly])>
            @if ($criteria->isEmpty())
                <x-empty-state
                    title="Nenhum critério cadastrado"
                    description="Adicione os critérios de avaliação até completar exatamente 10,00 pontos."
                />
            @else
                <div class="overflow-hidden rounded-xl border border-card-line bg-card shadow-xs">
                    <ul class="divide-y divide-line">
                        @foreach ($criteria as $index => $criterion)
                            <li
                                wire:key="criterion-{{ $criterion->id }}"
                                class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-md bg-canvas text-xs font-semibold text-ink-muted tabular-nums">
                                            {{ $index + 1 }}
                                        </span>
                                        <h4 class="font-medium text-ink">
                                            {{ $criterion->name }}
                                        </h4>
                                        <x-badge variant="brand" class="tabular-nums">
                                            0,00 a {{ \App\Support\Decimal::format($criterion->max_score) }}
                                        </x-badge>
                                    </div>

                                    @if ($criterion->description)
                                        <p class="text-sm leading-relaxed text-ink-muted">
                                            {{ $criterion->description }}
                                        </p>
                                    @endif
                                </div>

                                @if (! $readOnly)
                                    <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="move({{ $criterion->id }}, 'up')"
                                            @disabled($loop->first)
                                            class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-canvas disabled:pointer-events-none disabled:opacity-40"
                                            aria-label="Subir {{ $criterion->name }}"
                                        >
                                            Subir
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="move({{ $criterion->id }}, 'down')"
                                            @disabled($loop->last)
                                            class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-canvas disabled:pointer-events-none disabled:opacity-40"
                                            aria-label="Descer {{ $criterion->name }}"
                                        >
                                            Descer
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="edit({{ $criterion->id }})"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-canvas"
                                        >
                                            Editar
                                        </button>

                                        <button
                                            type="button"
                                            x-on:click="window.confirmDialog({
                                                title: 'Remover critério',
                                                description: @js('Deseja remover o critério ' . $criterion->name . '?'),
                                                acceptLabel: 'Remover',
                                                rejectLabel: 'Cancelar',
                                                accept: () => $wire.delete({{ $criterion->id }})
                                            })"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-danger/30 bg-danger-soft px-2.5 py-1.5 text-xs font-medium text-danger transition-colors hover:bg-danger hover:text-white"
                                        >
                                            Remover
                                        </button>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
