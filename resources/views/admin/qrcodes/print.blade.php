<x-app-layout :title="'Imprimir QR Codes — '.$symposium->name">
    <main class="mx-auto max-w-6xl px-4 py-5 sm:px-8 sm:py-8">
        <div class="print:hidden mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
            <div>
                <a href="{{ route('admin.symposia.works.index', $symposium) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700">Voltar aos trabalhos</a>
                <h1 class="mt-2 font-display text-2xl font-semibold text-ink">Imprimir QR Codes</h1>
                <p class="mt-1 text-sm text-ink-muted">{{ $symposium->name }} · {{ $symposium->edition }}</p>
            </div>
            @if ($works->isNotEmpty())
                <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary-hover">Imprimir</button>
            @endif
        </div>

        @if ($works->isEmpty())
            <x-empty-state title="Nenhum trabalho cadastrado" description="Cadastre trabalhos para gerar cartões com QR Code para avaliação.">
                <a href="{{ route('admin.symposia.works.create', $symposium) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">Cadastrar trabalho</a>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 print:grid-cols-2 print:gap-4">
                @foreach ($works as $item)
                    <article wire:key="print-qr-{{ $item['work']->id }}" class="break-inside-avoid flex min-h-64 flex-col items-center justify-between border border-line bg-white p-5 text-center print:min-h-0 print:border-black print:p-4">
                        <div class="mb-3 text-sm font-medium text-ink">{{ $symposium->name }} · {{ $symposium->edition }}</div>
                        <div class="w-40 [&_svg]:h-auto [&_svg]:w-full print:w-36" role="img" aria-label="QR Code para avaliar {{ $item['work']->title }}">{!! $item['svg'] !!}</div>
                        <div class="mt-3 space-y-1">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                <p class="text-xs font-semibold text-ink-muted">{{ $item['work']->code ?: 'Trabalho acadêmico' }}</p>
                                <x-badge :variant="$item['work']->normalizedPresentationType() ? 'brand' : 'neutral'">
                                    {{ $item['work']->normalizedPresentationType() ?? 'Não informada' }}
                                </x-badge>
                            </div>
                            <h2 class="text-sm font-semibold leading-snug text-ink">{{ $item['work']->title }}</h2>
                            <p class="text-xs text-ink-muted">{{ $item['work']->mainPresenter?->name }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </main>

    <style>
        @page {
            size: A4;
            margin: 12mm;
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
