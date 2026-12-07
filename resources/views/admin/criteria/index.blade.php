<x-app-layout :title="'Critérios — '.$symposium->name">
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
                        href="{{ route('admin.symposia.show', $symposium) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        Voltar ao simpósio
                    </a>
                </div>
            </div>

            <x-symposium-tabs :symposium="$symposium" active="criteria" />

            <livewire:admin.criteria.criteria-manager :symposium="$symposium" />
        </div>
    </x-sidebar>
</x-app-layout>
