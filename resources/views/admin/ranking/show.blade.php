<x-app-layout :title="'Resultados — '.$symposium->name">
    <x-sidebar :title="$symposium->name">
        <main class="space-y-6">
            <div class="print:hidden flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-semibold text-ink">Resultados e ranking</h1>
                    <p class="mt-1 text-sm text-ink-muted">{{ $symposium->name }} · {{ $symposium->edition }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.symposia.ranking.export', $symposium) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-brand-700">
                        <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Exportar XLSX</span>
                    </a>
                    <a href="{{ route('admin.symposia.score-report', $symposium) }}" class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink">Relatório de notas</a>
                    <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink">Imprimir ranking</button>
                </div>
            </div>

            <x-symposium-tabs :symposium="$symposium" active="ranking" />

            <div class="print:hidden">
                <livewire:admin.symposia.status-actions :symposium="$symposium" />
            </div>

            <livewire:admin.results.progress-cards :symposium="$symposium" />
            <livewire:admin.results.work-distribution-charts :symposium="$symposium" />
            <livewire:admin.results.evaluator-progress-table :symposium="$symposium" />
            <livewire:admin.results.ranking-table :symposium="$symposium" />
            <livewire:admin.results.absent-works-table :symposium="$symposium" />
        </main>
    </x-sidebar>
</x-app-layout>
