<x-app-layout :title="'QR Code — '.$work->title">
    <x-sidebar :title="$symposium->name">
        <div class="space-y-6">
            <x-page-header title="QR Code do trabalho" :description="$work->title">
                <x-slot:actions>
                    <a href="{{ route('admin.symposia.works.qrcode.download', [$symposium, $work]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary-hover">
                        Baixar SVG
                    </a>
                </x-slot:actions>
            </x-page-header>

            <x-symposium-tabs :symposium="$symposium" active="works" />

            <div class="grid gap-8 border-y border-line py-6 md:grid-cols-[minmax(0,1fr)_20rem] md:items-center">
                <div class="space-y-4">
                    <div>
                        <p class="text-sm font-medium text-ink-muted">{{ $symposium->name }} · {{ $symposium->edition }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                                {{ $work->normalizedPresentationType() ?? 'Não informada' }}
                            </x-badge>
                        </div>
                        <h2 class="mt-2 font-display text-2xl font-semibold leading-tight text-ink">{{ $work->title }}</h2>
                        <p class="mt-2 text-sm text-ink-muted">{{ $work->code ?: 'Sem código' }} · {{ $work->mainPresenter?->name }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-ink">Link da avaliação</p>
                        <a href="{{ $url }}" class="mt-1 block break-all text-sm text-brand-700 underline underline-offset-2">{{ $url }}</a>
                    </div>
                </div>
                <div class="mx-auto w-full max-w-xs border border-line bg-white p-4 [&_svg]:h-auto [&_svg]:w-full" role="img" aria-label="QR Code para avaliar {{ $work->title }}">
                    {!! $svg !!}
                </div>
            </div>

            <a href="{{ route('admin.symposia.works.index', $symposium) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700">Voltar aos trabalhos</a>
        </div>
    </x-sidebar>
</x-app-layout>
