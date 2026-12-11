<x-app-layout :title="$work->title.' — '.$symposium->name">
    <x-sidebar :title="$symposium->name">
        <main class="space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-badge variant="neutral">{{ $work->code ?: 'Sem código' }}</x-badge>
                        <x-badge :variant="$symposium->status->badgeVariant()">{{ $symposium->status->label() }}</x-badge>
                        <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                            {{ $work->normalizedPresentationType() ?? 'Não informada' }}
                        </x-badge>
                        @if ($work->isAbsent())
                            <x-badge variant="danger">Ausente</x-badge>
                        @endif
                    </div>

                    <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                        {{ $work->title }}
                    </h1>

                    <p class="text-sm text-ink-muted">
                        {{ $symposium->name }} · {{ $symposium->edition }}
                    </p>
                </div>

                <div class="print:hidden flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.symposia.works.index', $symposium) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        Voltar aos trabalhos
                    </a>

                    <a
                        href="{{ route('admin.symposia.works.qrcode', [$symposium, $work]) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        QR Code
                    </a>

                    @if (! $symposium->status->isReadOnly())
                        <a
                            href="{{ route('admin.symposia.works.edit', [$symposium, $work]) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover"
                        >
                            Editar trabalho
                        </a>

                        @if ($work->isAbsent())
                            <form id="work-reactivate-form" method="POST" action="{{ route('admin.symposia.works.reactivate', [$symposium, $work]) }}" class="hidden">
                                @csrf
                                @method('PATCH')
                            </form>
                            <button
                                type="button"
                                x-data
                                x-on:click="window.confirmDialog({
                                    title: 'Reativar trabalho',
                                    description: @js('Deseja reativar '.$work->title.' para que volte a aceitar avaliações e constar nos resultados?'),
                                    acceptLabel: 'Reativar Trabalho',
                                    accept: () => document.getElementById('work-reactivate-form').submit()
                                })"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-200 bg-brand-50 px-4 py-2.5 text-sm font-medium text-brand-800 transition-colors hover:bg-brand-100"
                            >
                                Reativar Trabalho
                            </button>
                        @else
                            <form id="work-mark-absent-form" method="POST" action="{{ route('admin.symposia.works.mark-absent', [$symposium, $work]) }}" class="hidden">
                                @csrf
                                @method('PATCH')
                            </form>
                            <button
                                type="button"
                                x-data
                                x-on:click="window.confirmDialog({
                                    title: 'Declarar trabalho ausente',
                                    description: @js('Deseja declarar '.$work->title.' como ausente? O trabalho será bloqueado para notas e excluído das métricas e do ranking.'),
                                    acceptLabel: 'Declarar Ausente',
                                    accept: () => document.getElementById('work-mark-absent-form').submit()
                                })"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-danger/30 bg-surface px-4 py-2.5 text-sm font-medium text-danger transition-colors hover:bg-danger-soft"
                            >
                                Declarar Ausente
                            </button>
                        @endif
                    @endif

                    <button
                        type="button"
                        onclick="window.print()"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        Imprimir
                    </button>
                </div>
            </div>

            <div class="print:hidden">
                <x-symposium-tabs :symposium="$symposium" active="works" />
            </div>

            @error('form')
                <x-alert type="danger" title="Ação não permitida" :dismissible="false">{{ $message }}</x-alert>
            @enderror

            @if ($work->isAbsent())
                <x-alert type="danger" title="Trabalho declarado como ausente" :dismissible="false">
                    Este trabalho está marcado como ausente. Ele não aceita lançamento de notas e está excluído das métricas de progresso e do ranking final.
                </x-alert>
            @endif

            <section aria-label="Resumo das avaliações" class="grid gap-3 sm:grid-cols-3">
                <article class="rounded-xl border border-card-line bg-card p-4 shadow-xs">
                    <p class="text-sm text-ink-muted">Nota final (média)</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">
                        {{ $details->finalScore !== null ? $formatScore($details->finalScore) : 'Aguardando avaliação' }}
                    </p>
                </article>

                <article class="rounded-xl border border-card-line bg-card p-4 shadow-xs">
                    <p class="text-sm text-ink-muted">Avaliações concluídas</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">
                        {{ $details->receivedCount }}/{{ $details->expectedCount }}
                    </p>
                </article>

                <article class="rounded-xl border border-card-line bg-card p-4 shadow-xs">
                    <p class="text-sm text-ink-muted">Avaliações pendentes</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">
                        {{ $details->pendingCount }}
                    </p>
                </article>
            </section>

            <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <article class="rounded-xl border border-card-line bg-card p-6 shadow-xs">
                    <h2 class="font-display text-lg font-semibold text-ink">Dados do trabalho</h2>
                    <dl class="mt-4 divide-y divide-line text-sm">
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-ink-muted">Código</dt>
                            <dd class="text-right font-medium text-ink">{{ $work->code ?: 'Não informado' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-ink-muted">Modalidade</dt>
                            <dd class="text-right font-medium text-ink">
                                <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                                    {{ $work->normalizedPresentationType() ?? 'Não informada' }}
                                </x-badge>
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-ink-muted">Área temática</dt>
                            <dd class="text-right font-medium text-ink">{{ $work->thematicArea?->name ?: 'Não informada' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-ink-muted">Local</dt>
                            <dd class="text-right font-medium text-ink">{{ $work->location ?: 'Não informado' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-ink-muted">Horário</dt>
                            <dd class="text-right font-medium tabular-nums text-ink">{{ $work->schedule?->format('d/m/Y H:i') ?: 'Não informado' }}</dd>
                        </div>
                    </dl>
                </article>

                <article class="rounded-xl border border-card-line bg-card p-6 shadow-xs lg:col-span-2">
                    <h2 class="font-display text-lg font-semibold text-ink">Autores e apresentadores</h2>
                    @if ($work->presenters->isEmpty())
                        <p class="mt-4 text-sm text-ink-muted">Nenhum apresentador cadastrado para este trabalho.</p>
                    @else
                        <ul class="mt-4 divide-y divide-line">
                            @foreach ($work->presenters as $presenter)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-ink">{{ $presenter->name }}</span>
                                            @if ($presenter->is_main)
                                                <x-badge variant="brand">Principal</x-badge>
                                            @endif
                                        </div>
                                        @if ($presenter->email || $presenter->institution)
                                            <p class="mt-0.5 text-xs text-ink-muted">
                                                {{ collect([$presenter->institution, $presenter->email])->filter()->implode(' · ') }}
                                            </p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            </section>

            <div class="print:hidden">
                <livewire:admin.works.work-evaluators-manager :symposium="$symposium" :work="$work" />
            </div>

            <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display text-xl font-semibold text-ink">Avaliações detalhadas</h2>
                    @if ($details->expectedCount > 0)
                        <span class="text-sm tabular-nums text-ink-muted">
                            {{ $details->receivedCount }} de {{ $details->expectedCount }} {{ $details->expectedCount === 1 ? 'atribuição concluída' : 'atribuições concluídas' }}
                        </span>
                    @endif
                </div>

                @if ($details->expectedCount === 0)
                    <x-empty-state
                        title="Nenhum avaliador atribuído"
                        description="Distribua este trabalho na aba Distribuição para começar a receber avaliações."
                    >
                        <x-slot:action>
                            <a
                                href="{{ route('admin.symposia.assignments.index', $symposium) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary-hover"
                            >
                                Ir para distribuição
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    @if ($details->evaluations === [])
                        <div class="rounded-xl border border-card-line bg-card p-6 text-sm text-ink-muted shadow-xs">
                            Nenhuma avaliação foi concluída para este trabalho até o momento.
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($details->evaluations as $evaluation)
                                <article class="break-inside-avoid rounded-xl border border-card-line bg-card shadow-xs">
                                    <header class="flex flex-wrap items-start justify-between gap-4 border-b border-line px-5 py-4">
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="font-display text-lg font-semibold text-ink">{{ $evaluation['evaluator_name'] }}</h3>
                                                <x-badge variant="success">Avaliado</x-badge>
                                                @if ($evaluation['is_self_assigned'])
                                                    <x-badge variant="accent">Auto-atribuído</x-badge>
                                                @endif
                                            </div>
                                            <p class="text-xs text-ink-muted">
                                                {{ $evaluation['evaluator_email'] }}
                                                @if ($evaluation['updated_at'])
                                                    · Atualizado em {{ $evaluation['updated_at']->format('d/m/Y H:i') }}
                                                @endif
                                            </p>
                                        </div>

                                        <div class="shrink-0 text-right">
                                            <p class="text-xs font-medium text-ink-muted">Nota da avaliação</p>
                                            <p class="mt-0.5 text-2xl font-semibold tabular-nums text-ink">{{ $formatScore($evaluation['total']) }}</p>
                                        </div>
                                    </header>

                                    @if ($evaluation['scores'] === [])
                                        <p class="px-5 py-4 text-sm text-ink-muted">Nenhum critério cadastrado neste simpósio.</p>
                                    @else
                                        <div class="overflow-x-auto">
                                            <table class="min-w-full divide-y divide-line text-left text-sm">
                                                <thead class="bg-canvas text-ink-muted">
                                                    <tr>
                                                        <th scope="col" class="px-5 py-3 font-medium">Critério</th>
                                                        <th scope="col" class="px-5 py-3 text-right font-medium">Nota máxima</th>
                                                        <th scope="col" class="px-5 py-3 text-right font-medium">Nota atribuída</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-line">
                                                    @foreach ($evaluation['scores'] as $score)
                                                        <tr>
                                                            <th scope="row" class="px-5 py-3 font-medium text-ink">
                                                                {{ $score['criterion'] }}
                                                                @if ($score['description'])
                                                                    <p class="mt-0.5 text-xs font-normal text-ink-muted">{{ $score['description'] }}</p>
                                                                @endif
                                                            </th>
                                                            <td class="px-5 py-3 text-right tabular-nums text-ink-muted">
                                                                {{ $formatScore($score['max_score']) }}
                                                            </td>
                                                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">
                                                                @if ($score['score'] !== null)
                                                                    {{ $formatScore($score['score']) }}
                                                                @else
                                                                    <span class="font-normal text-ink-muted">Não pontuado</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                                <tfoot class="border-t border-line bg-canvas/60">
                                                    <tr>
                                                        <th scope="row" colspan="2" class="px-5 py-3 font-semibold text-ink">Total da avaliação</th>
                                                        <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ $formatScore($evaluation['total']) }}</td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    @endif

                                    <div class="border-t border-line px-5 py-4">
                                        <h4 class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Observações do avaliador</h4>
                                        @if ($evaluation['comments'] !== null)
                                            <div class="mt-2 rounded-lg border border-line bg-canvas p-4 text-sm leading-relaxed whitespace-pre-line text-ink">
                                                {{ $evaluation['comments'] }}
                                            </div>
                                        @else
                                            <p class="mt-2 text-sm text-ink-muted">Nenhuma observação registrada por este avaliador.</p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if ($details->pendingEvaluators !== [])
                        <article class="break-inside-avoid rounded-xl border border-card-line bg-card shadow-xs">
                            <div class="border-b border-line px-5 py-4">
                                <h3 class="font-display text-lg font-semibold text-ink">Avaliadores pendentes</h3>
                            </div>
                            <ul class="divide-y divide-line">
                                @foreach ($details->pendingEvaluators as $pending)
                                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 text-sm">
                                        <div>
                                            <p class="font-medium text-ink">{{ $pending['evaluator_name'] }}</p>
                                            <p class="text-xs text-ink-muted">{{ $pending['evaluator_email'] }}</p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($pending['is_self_assigned'])
                                                <x-badge variant="brand">Auto-atribuído</x-badge>
                                            @endif
                                            <x-badge variant="accent">Pendente</x-badge>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    @endif
                @endif
            </section>
        </main>
    </x-sidebar>
</x-app-layout>
