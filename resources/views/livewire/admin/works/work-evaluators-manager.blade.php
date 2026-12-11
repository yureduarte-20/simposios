<section class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6" aria-labelledby="work-evaluators-heading">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
        <div>
            <h2 id="work-evaluators-heading" class="font-display text-lg font-semibold text-ink">
                Gerenciar avaliadores do trabalho
            </h2>
            <p class="mt-1 text-sm text-ink-muted">
                Adicione ou remova avaliadores vinculados a este simpósio diretamente neste trabalho.
            </p>
        </div>
        <x-badge variant="neutral" class="tabular-nums">
            {{ $assignments->count() }} {{ $assignments->count() === 1 ? 'avaliador' : 'avaliadores' }}
        </x-badge>
    </div>

    @error('form')
        <x-alert type="danger" title="Ação não permitida" :dismissible="false" class="mt-4">{{ $message }}</x-alert>
    @enderror

    @if (! $readOnly)
        <div class="mt-4">
            @if ($availableEvaluators->isEmpty())
                <p class="rounded-lg border border-line bg-canvas px-4 py-3 text-sm text-ink-muted">
                    Todos os avaliadores ativos vinculados a este simpósio já estão atribuídos a este trabalho.
                    <a
                        href="{{ route('admin.symposia.evaluators.index', $symposium) }}"
                        class="font-medium text-brand-700 underline-offset-4 hover:underline"
                    >
                        Vincular na aba Avaliadores
                    </a>.
                </p>
            @else
                <form wire:submit="addEvaluator" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <x-select.native
                        wire:model="selectedEvaluatorId"
                        id="work-add-evaluator"
                        label="Adicionar avaliador vinculado ao simpósio"
                        class="flex-1"
                    >
                        <option value="">Selecione um avaliador</option>
                        @foreach ($availableEvaluators as $evaluator)
                            <option value="{{ $evaluator->id }}">{{ $evaluator->name }} ({{ $evaluator->email }})</option>
                        @endforeach
                    </x-select.native>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="addEvaluator"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover disabled:opacity-60"
                    >
                        Adicionar avaliador
                    </button>
                </form>
            @endif
        </div>
    @endif

    @if ($assignments->isEmpty())
        <p class="mt-4 text-sm text-ink-muted">Nenhum avaliador atribuído a este trabalho até o momento.</p>
    @else
        <ul class="mt-5 divide-y divide-line border-t border-line">
            @foreach ($assignments as $assignment)
                <li wire:key="work-evaluator-{{ $assignment->id }}" class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-ink">{{ $assignment->evaluator->name }}</span>
                            @if ($assignment->evaluation)
                                <x-badge variant="success">Avaliado</x-badge>
                            @else
                                <x-badge variant="accent">Pendente</x-badge>
                            @endif
                            @if ($assignment->is_self_assigned)
                                <x-badge variant="brand">Auto-atribuído</x-badge>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-ink-muted">{{ $assignment->evaluator->email }}</p>
                    </div>

                    @if (! $readOnly)
                        <div class="shrink-0">
                            @if ($assignment->evaluation !== null)
                                <span class="text-xs text-ink-muted">Avaliação concluída</span>
                            @else
                                <button
                                    type="button"
                                    x-on:click="window.confirmDialog({
                                        title: 'Remover avaliador do trabalho',
                                        description: @js('Deseja remover '.$assignment->evaluator->name.' da avaliação deste trabalho?'),
                                        acceptLabel: 'Remover',
                                        accept: () => $wire.removeEvaluator({{ $assignment->evaluator_id }})
                                    })"
                                    class="inline-flex min-h-11 items-center rounded-lg border border-danger/30 px-3 py-2 text-xs font-medium text-danger hover:bg-danger-soft"
                                >
                                    Remover
                                </button>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
