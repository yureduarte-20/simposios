<div class="mt-4 space-y-6">
    <header class="border-b border-line pb-5">
        <p class="text-sm font-medium text-ink-muted">{{ $work->symposium->name }} · {{ $work->symposium->edition }}</p>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                {{ $work->normalizedPresentationType() ?? 'Não informada' }}
            </x-badge>
        </div>
        <h1 class="mt-2 font-display text-2xl font-semibold leading-tight tracking-tight text-ink sm:text-3xl">{{ $work->title }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ $work->code ?: 'Trabalho acadêmico' }}</p>
        <p class="mt-3 text-sm leading-relaxed text-ink-muted">{{ $work->presenter_names }}</p>
    </header>
    <x-errors />
    @if ($absent)
        <x-alert type="danger" title="Trabalho declarado como ausente" :dismissible="false">
            Este trabalho foi declarado como ausente e não aceita lançamento ou edição de notas.
        </x-alert>
    @elseif ($draft)
        <x-alert type="warning" title="Simpósio ainda não aberto" :dismissible="false">Este simpósio ainda não foi aberto para avaliações.</x-alert>
    @else
        @if ($readOnly)
            <x-alert type="warning" title="Avaliação somente leitura" :dismissible="false">Este simpósio está encerrado. As notas registradas podem ser consultadas, mas não alteradas.</x-alert>
        @else
            <form id="evaluator-mark-absent-form" method="POST" action="{{ route('evaluation.mark-absent', $work) }}" class="hidden">
                @csrf
            </form>
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-3">
                <p class="text-xs leading-relaxed text-ink-muted">O apresentador não compareceu à apresentação?</p>
                <button
                    type="button"
                    x-data
                    x-on:click="window.confirmDialog({
                        title: 'Declarar apresentador ausente',
                        description: @js('Confirma que o(a) apresentador(a) de '.$work->title.' está ausente? O trabalho será bloqueado para avaliações.'),
                        acceptLabel: 'Confirmar ausência',
                        accept: () => document.getElementById('evaluator-mark-absent-form').submit()
                    })"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-danger/30 px-3 py-2 text-xs font-medium text-danger transition-colors hover:bg-danger-soft"
                >
                    Apresentador Ausente
                </button>
            </div>
        @endif

        <form
            wire:submit="save"
            class="space-y-6"
            novalidate
            x-data="{
                cents: @js($totalCents),
                parseCents(value) {
                    const normalized = String(value ?? '').trim().replace(',', '.');
                    if (!/^\d+(\.\d{1,2})?$/.test(normalized)) return 0;
                    const [whole, fraction = ''] = normalized.split('.');
                    return Number(whole) * 100 + Number((fraction + '00').slice(0, 2));
                },
                update() {
                    this.cents = [...$el.querySelectorAll('[data-score-input]')]
                        .reduce((sum, input) => sum + this.parseCents(input.value), 0);
                },
                format() {
                    return `${Math.floor(this.cents / 100)},${String(this.cents % 100).padStart(2, '0')}`;
                }
            }"
            x-init="$nextTick(() => update())"
            x-on:input="if ($event.target.matches('[data-score-input]')) update()"
        >
            <fieldset class="space-y-5" @disabled($readOnly)>
                <legend class="font-display text-xl font-semibold text-ink">Critérios de avaliação</legend>
                @foreach ($work->symposium->criteria as $criterion)
                    <div class="border-b border-line pb-5" wire:key="score-{{ $criterion->id }}">
                        <label for="score-{{ $criterion->id }}" class="block text-base font-semibold text-ink">
                            {{ $criterion->name }}
                            <span class="font-normal text-ink-muted">(0,00 a {{ \App\Support\Decimal::format($criterion->max_score) }})</span>
                        </label>
                        @if ($criterion->description)
                            <p id="criterion-description-{{ $criterion->id }}" class="mt-1 text-sm leading-relaxed text-ink-muted">{{ $criterion->description }}</p>
                        @endif
                        <input
                            wire:model="scores.{{ $criterion->id }}"
                            data-score-input
                            data-max-cents="{{ $criterion->max_score->multipliedBy(100)->toInt() }}"
                            id="score-{{ $criterion->id }}"
                            name="scores[{{ $criterion->id }}]"
                            type="text"
                            inputmode="decimal"
                            autocomplete="off"
                            aria-describedby="@if($criterion->description)criterion-description-{{ $criterion->id }} @endif score-error-{{ $criterion->id }}"
                            @if ($errors->has('scores.'.$criterion->id)) aria-invalid="true" @endif
                            x-bind:aria-invalid="parseCents($el.value) > Number($el.dataset.maxCents) ? 'true' : null"
                            x-bind:class="{ 'border-danger': parseCents($el.value) > Number($el.dataset.maxCents) }"
                            class="mt-2 min-h-12 w-full rounded-lg border border-line bg-surface px-4 py-3 text-base text-ink focus:border-primary focus:outline-none focus:ring-primary disabled:bg-canvas disabled:text-ink-muted"
                            placeholder="0,00"
                        >
                        <p id="score-error-{{ $criterion->id }}" class="mt-1 min-h-5 text-sm font-medium text-danger" role="alert">@error('scores.'.$criterion->id){{ $message }}@enderror</p>
                    </div>
                @endforeach
            </fieldset>

            <div>
                <label for="evaluation-comments" class="block text-base font-semibold text-ink">Observações (opcional)</label>
                <textarea
                    wire:model="comments"
                    id="evaluation-comments"
                    name="comments"
                    rows="4"
                    maxlength="10000"
                    @disabled($readOnly)
                    class="mt-2 min-h-28 w-full rounded-lg border border-line bg-surface px-4 py-3 text-base leading-relaxed text-ink focus:border-primary focus:outline-none focus:ring-primary disabled:bg-canvas disabled:text-ink-muted"
                ></textarea>
                @error('comments')<p class="mt-1 text-sm font-medium text-danger" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-surface/95 px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-sm sm:static sm:rounded-xl sm:border sm:px-5 sm:py-4">
                <div class="mx-auto flex max-w-3xl items-center justify-between gap-4">
                    <p class="text-base font-semibold tabular-nums text-ink" aria-live="polite">Total: <span x-text="format()"></span> / 10,00</p>
                    @if (! $readOnly)
                        <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-lg bg-primary px-5 py-3 text-base font-semibold text-primary-foreground hover:bg-primary-hover disabled:opacity-60">
                            <span wire:loading.remove wire:target="save">Salvar avaliação</span>
                            <span wire:loading wire:target="save">Salvando avaliação…</span>
                        </button>
                    @endif
                </div>
            </div>
        </form>
    @endif

    @if ($readOnly && $evaluation)
        <section class="space-y-3 border-t border-line pt-5" aria-labelledby="saved-evaluation-title">
            <h2 id="saved-evaluation-title" class="font-display text-xl font-semibold text-ink">Notas registradas</h2>
            @foreach ($evaluation->scores as $score)
                <p class="flex justify-between gap-4 text-sm"><span>{{ $score->criterion->name }}</span><strong class="tabular-nums">{{ \App\Support\Decimal::format($score->score) }}</strong></p>
            @endforeach
            @if ($evaluation->comments)<p class="border-t border-line pt-3 text-sm leading-relaxed text-ink-muted">{{ $evaluation->comments }}</p>@endif
        </section>
    @endif

    <a href="{{ route('evaluator.works.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700">Voltar para Meus Trabalhos</a>
</div>
