<x-app-layout :title="$work->title">
    <main class="mx-auto min-h-dvh w-full max-w-3xl px-4 py-5 pb-28 sm:px-8 sm:py-8">
        <a href="{{ route('evaluator.works.index') }}"
            class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700 hover:text-brand-900">
            Meus Trabalhos
        </a>

        @if ($workAbsent)
            <div class="mt-4 space-y-6">
                <header class="border-b border-line pb-5">
                    <p class="text-sm font-medium text-ink-muted">{{ $work->symposium->name }} ·
                        {{ $work->symposium->edition }}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                            {{ $work->normalizedPresentationType() ?? 'Não informada' }}
                        </x-badge>
                    </div>
                    <h1 class="mt-2 font-display text-2xl font-semibold leading-tight tracking-tight text-ink sm:text-3xl">
                        {{ $work->title }}
                    </h1>
                    <p class="mt-1 text-sm text-ink-muted">{{ $work->code ?: 'Trabalho acadêmico' }}</p>
                    <p class="mt-3 text-sm leading-relaxed text-ink-muted">{{ $work->presenter_names }}</p>
                </header>

                <x-alert type="danger" title="Trabalho declarado como ausente" :dismissible="false">
                    Este trabalho foi declarado como ausente e não aceita lançamento ou edição de notas.
                </x-alert>

                <a href="{{ route('evaluator.works.index') }}"
                    class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700">
                    Voltar para Meus Trabalhos
                </a>
            </div>
        @elseif ($requiresSelfAssignment)
            @if($hasReachedMaxEvalutation)
                <x-alert type="danger" title="Trabalho alcançou o número máximo de trabalhos permitido." :dismissible="false" />
                <a href="{{ route('evaluator.works.index') }}"
                    class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700 hover:text-brand-900">
                    <- Voltar para Meus Trabalhos </a>
            @else
                        <section role="alertdialog" aria-modal="true" aria-labelledby="self-assign-title"
                            aria-describedby="self-assign-description"
                            class="mt-4 rounded-xl border border-card-line bg-card p-5 shadow-sm sm:p-6">
                            <div class="flex items-start gap-3">
                                <div
                                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-accent-100 bg-accent-50 text-accent-700">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <h1 id="self-assign-title"
                                        class="font-display text-2xl font-semibold leading-tight text-ink">
                                        Confirmar avaliação de trabalho não atribuído
                                    </h1>
                                    <p id="self-assign-description" class="mt-2 text-base leading-relaxed text-ink">
                                        Você não foi atribuído para avaliar este trabalho. Tem certeza que deseja continuar?
                                    </p>
                                    <p class="mt-2 text-sm font-bold leading-relaxed text-accent-700">
                                        Atenção: só escolha um trabalho no qual você não foi atribuído se o organizador
                                        autorizar.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5 rounded-lg border border-line bg-canvas p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-medium text-ink-muted">
                                        {{ $work->symposium->name }} · {{ $work->symposium->edition }}@if ($work->code) ·
                                        {{ $work->code }}@endif
                                    </p>
                                    <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                                        {{ $work->normalizedPresentationType() ?? 'Não informada' }}
                                    </x-badge>
                                </div>
                                <h2 class="mt-1 font-display text-lg font-semibold leading-snug text-ink">
                                    {{ $work->title }}
                                </h2>
                                <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
                                    <span class="font-medium text-ink">Apresentador(es):</span> {{ $work->presenter_names }}
                                </p>
                            </div>

                            <form method="POST" action="{{ route('evaluation.self-assign', $work) }}"
                                class="mt-6 flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:justify-end"
                                x-data="{
                                                                    seconds: 15,
                                                                    submitting: false,
                                                                    timer: null,
                                                                    init() {
                                                                        this.timer = setInterval(() => {
                                                                            if (this.seconds > 0) {
                                                                                this.seconds--;
                                                                            }
                                                                            if (this.seconds <= 0 && this.timer) {
                                                                                clearInterval(this.timer);
                                                                                this.timer = null;
                                                                            }
                                                                        }, 1000);
                                                                    },
                                                                    destroy() {
                                                                        if (this.timer) {
                                                                            clearInterval(this.timer);
                                                                            this.timer = null;
                                                                        }
                                                                    }
                                                                }"
                                x-on:submit="if (seconds > 0 || submitting) { $event.preventDefault(); return; } submitting = true;">
                                @csrf
                                <a href="{{ route('evaluator.works.index') }}"
                                    class="inline-flex min-h-12 items-center justify-center rounded-lg border border-line bg-surface px-4 py-3 text-base font-medium text-ink transition-colors hover:bg-canvas focus:outline-none focus:ring-2 focus:ring-primary">
                                    Cancelar / Meus Trabalhos
                                </a>
                                <button type="submit" disabled x-bind:disabled="seconds > 0 || submitting"
                                    class="inline-flex min-h-12 items-center justify-center rounded-lg bg-primary px-5 py-3 text-base font-semibold text-primary-foreground transition-colors hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary disabled:cursor-not-allowed disabled:opacity-60">
                                    <span class="tabular-nums"
                                        x-text="submitting ? 'Confirmando…' : (seconds > 0 ? `OK (${seconds}s)` : 'OK, continuar')">OK
                                        (5s)</span>
                                </button>
                            </form>

                            <form id="self-assign-mark-absent-form" method="POST"
                                action="{{ route('evaluation.mark-absent', $work) }}" class="hidden">
                                @csrf
                            </form>
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                                <p class="text-xs leading-relaxed text-ink-muted">O apresentador não compareceu à apresentação?
                                </p>
                                <button type="button" x-data x-on:click="window.confirmDialog({
                                                                    title: 'Declarar apresentador ausente',
                                                                    description: @js('Confirma que o(a) apresentador(a) de ' . $work->title . ' está ausente? O trabalho será bloqueado para avaliações.'),
                                                                    acceptLabel: 'Confirmar ausência',
                                                                    accept: () => document.getElementById('self-assign-mark-absent-form').submit()
                                                                })"
                                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-danger/30 px-3 py-2 text-xs font-medium text-danger transition-colors hover:bg-danger-soft">
                                    Apresentador Ausente
                                </button>
                            </div>
                        </section>
                    @endif
        @else
                    <livewire:evaluator.evaluation-form :work="$work" />
                @endif
    </main>
</x-app-layout>