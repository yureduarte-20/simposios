<x-app-layout :title="'Relatório de notas — '.$symposium->name">
    <main class="mx-auto max-w-6xl px-4 py-5 sm:px-8 sm:py-8 print:max-w-none print:p-0">
        <header class="print:hidden mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
            <div>
                <a href="{{ route('admin.symposia.ranking', $symposium) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700">Voltar aos resultados</a>
                <h1 class="mt-2 font-display text-2xl font-semibold text-ink">Relatório de notas</h1>
                <p class="mt-1 text-sm text-ink-muted">{{ $symposium->name }} · {{ $symposium->edition }}</p>
            </div>
            <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">Imprimir relatório</button>
        </header>

        <livewire:admin.results.score-report :symposium="$symposium" />
    </main>

    <style>
        @page {
            size: A4;
            margin: 14mm;
        }

        @media print {
            body {
                background: #fff;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</x-app-layout>
