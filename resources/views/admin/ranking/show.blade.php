<x-app-layout :title="'Resultados — '.$symposium->name">
    <x-sidebar :title="$symposium->name">
        <main class="space-y-6">
            <div class="print:hidden flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-semibold text-ink">Resultados e ranking</h1>
                    <p class="mt-1 text-sm text-ink-muted">{{ $symposium->name }} · {{ $symposium->edition }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.symposia.score-report', $symposium) }}" class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink">Relatório de notas</a>
                    <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink">Imprimir ranking</button>
                </div>
            </div>

            <x-symposium-tabs :symposium="$symposium" active="ranking" />

            <div class="print:hidden">
                <livewire:admin.symposia.status-actions :symposium="$symposium" />
            </div>

            <livewire:admin.results.progress-cards :symposium="$symposium" />
            <livewire:admin.results.evaluator-progress-table :symposium="$symposium" />
            <livewire:admin.results.ranking-table :symposium="$symposium" />
        </main>
    </x-sidebar>
</x-app-layout>
