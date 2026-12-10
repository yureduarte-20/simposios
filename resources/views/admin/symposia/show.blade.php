<x-app-layout :title="$symposium->name">
    <x-sidebar :title="$symposium->name">
        <div class="space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                            {{ $symposium->name }}
                        </h2>
                        <x-badge :variant="$symposium->status->badgeVariant()">
                            {{ $symposium->status->label() }}
                        </x-badge>
                    </div>

                    <p class="text-sm text-ink-muted tabular-nums">
                        Edição {{ $symposium->edition }} · {{ $symposium->start_date->format('d/m/Y') }} a {{ $symposium->end_date->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('admin.symposia.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        Todos os simpósios
                    </a>

                    @if (! $symposium->status->isReadOnly())
                        <a
                            href="{{ route('admin.symposia.edit', $symposium) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover"
                        >
                            Editar simpósio
                        </a>
                    @endif
                </div>
            </div>

            <x-symposium-tabs :symposium="$symposium" active="overview" />

            <livewire:admin.symposia.status-actions :symposium="$symposium" />

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="rounded-xl border border-card-line bg-card p-6 shadow-xs lg:col-span-2">
                    <h3 class="font-display text-lg font-semibold text-ink">
                        Informações do evento
                    </h3>

                    @if ($symposium->description)
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink-muted">
                            {{ $symposium->description }}
                        </p>
                    @else
                        <p class="mt-3 text-sm text-ink-muted">
                            Nenhuma descrição cadastrada para este simpósio.
                        </p>
                    @endif
                </div>

                <div class="space-y-4 rounded-xl border border-card-line bg-card p-6 shadow-xs">
                    <h3 class="font-display text-lg font-semibold text-ink">
                        Resumo estrutural
                    </h3>

                    <dl class="divide-y divide-line text-sm">
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-ink-muted">Status atual</dt>
                            <dd class="font-medium text-ink">{{ $symposium->status->label() }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-ink-muted">Critérios cadastrados</dt>
                            <dd class="font-medium text-ink tabular-nums">{{ $symposium->criteria_count }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-ink-muted">Trabalhos cadastrados</dt>
                            <dd class="font-medium text-ink tabular-nums">{{ $symposium->works_count }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-ink-muted">Avaliadores vinculados</dt>
                            <dd class="font-medium text-ink tabular-nums">{{ $symposium->evaluators_count }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </x-sidebar>
</x-app-layout>
