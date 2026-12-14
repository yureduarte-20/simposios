<div class="space-y-6">
    @error('form')
        <x-alert type="danger" title="Ação não permitida" :dismissible="false">{{ $message }}</x-alert>
    @enderror

    <section class="overflow-hidden rounded-xl border border-card-line bg-card shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-ink">Avaliadores vinculados</h2>
                <p class="text-sm text-ink-muted">Apenas avaliadores vinculados visualizam este simpósio e podem avaliar seus trabalhos.</p>
            </div>
            <x-badge variant="neutral" class="tabular-nums">{{ $linkedEvaluators->count() }} {{ $linkedEvaluators->count() === 1 ? 'avaliador' : 'avaliadores' }}</x-badge>
        </div>

        @if ($linkedEvaluators->isEmpty())
            <div class="p-5">
                <x-empty-state
                    title="Nenhum avaliador vinculado"
                    description="Adicione avaliadores abaixo para liberar o acesso a este simpósio."
                />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-canvas text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Avaliador</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status da conta</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Atribuições</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Avaliações concluídas</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($linkedEvaluators as $evaluator)
                            <tr wire:key="linked-evaluator-{{ $evaluator->id }}">
                                <td class="px-5 py-4">
                                    <p class="font-medium text-ink">{{ $evaluator->name }}</p>
                                    <p class="text-xs text-ink-muted">{{ $evaluator->email }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <x-badge :variant="$evaluator->is_active ? 'success' : 'neutral'">
                                        {{ $evaluator->is_active ? 'Ativo' : 'Inativo' }}
                                    </x-badge>
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums">{{ $evaluator->symposium_assignments_count }}</td>
                                <td class="px-5 py-4 text-right tabular-nums">{{ $evaluator->symposium_completed_count }}</td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        @if ($evaluator->is_active)
                                            <form method="POST" action="{{ route('admin.evaluators.impersonate', $evaluator->id) }}">
                                                @csrf
                                                <input type="hidden" name="return_url" value="{{ route('admin.symposia.evaluators.index', $symposium) }}">
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-11 items-center rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-medium text-brand-700 transition-colors hover:bg-brand-100"
                                                >
                                                    Acessar como
                                                </button>
                                            </form>
                                        @endif
                                        @if (! $readOnly)
                                            <button
                                                type="button"
                                                x-on:click="window.confirmDialog({
                                                    title: 'Remover avaliador do simpósio',
                                                    description: @js('Deseja desvincular '.$evaluator->name.' deste simpósio? Atribuições pendentes sem avaliação serão removidas.'),
                                                    acceptLabel: 'Remover',
                                                    accept: () => $wire.removeEvaluator({{ $evaluator->id }})
                                                })"
                                                class="inline-flex min-h-11 items-center rounded-lg border border-danger/30 px-3 py-2 text-xs font-medium text-danger hover:bg-danger-soft"
                                            >
                                                Remover
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if (! $readOnly)
        <section class="overflow-hidden rounded-xl border border-card-line bg-card shadow-xs">
            <div class="space-y-4 border-b border-line px-5 py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink">Adicionar avaliadores</h2>
                        <p class="text-sm text-ink-muted">Selecione avaliadores ativos cadastrados no sistema para vincular a este simpósio.</p>
                    </div>
                    <x-badge variant="neutral" class="tabular-nums">{{ $availableEvaluators->count() }} disponíveis</x-badge>
                </div>

                <x-input
                    wire:model.live.debounce.250ms="searchAvailable"
                    id="symposium-evaluators-search"
                    type="search"
                    label="Buscar avaliador disponível"
                    placeholder="Nome ou e-mail"
                />
            </div>

            @if ($availableEvaluators->isEmpty())
                <div class="p-5">
                    <x-empty-state
                        title="Nenhum avaliador disponível"
                        description="Todos os avaliadores ativos já estão vinculados ou ajuste o filtro de busca."
                    />
                </div>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($availableEvaluators as $evaluator)
                        <li wire:key="available-evaluator-{{ $evaluator->id }}" class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="font-medium text-ink">{{ $evaluator->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $evaluator->email }}</p>
                            </div>
                            <button
                                type="button"
                                wire:click="addEvaluator({{ $evaluator->id }})"
                                wire:loading.attr="disabled"
                                wire:target="addEvaluator({{ $evaluator->id }})"
                                class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover disabled:opacity-60"
                            >
                                Adicionar
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
