@props([
    'symposium',
    'active' => 'overview',
])

@php
    $tabs = [
        [
            'key' => 'overview',
            'label' => 'Visão geral',
            'route' => 'admin.symposia.show',
        ],
        [
            'key' => 'criteria',
            'label' => 'Critérios',
            'route' => 'admin.symposia.criteria.index',
        ],
        [
            'key' => 'works',
            'label' => 'Trabalhos',
            'route' => 'admin.symposia.works.index',
        ],
        [
            'key' => 'evaluators',
            'label' => 'Avaliadores',
            'route' => 'admin.symposia.evaluators.index',
        ],
        [
            'key' => 'assignments',
            'label' => 'Distribuição',
            'route' => 'admin.symposia.assignments.index',
        ],
        [
            'key' => 'ranking',
            'label' => 'Resultados',
            'route' => 'admin.symposia.ranking',
        ],
    ];
@endphp

<div class="border-b border-line">
    <nav class="-mb-px flex flex-wrap gap-2 sm:gap-4" aria-label="Seções do simpósio">
        @foreach ($tabs as $tab)
            @php
                $isActive = $active === $tab['key'];
                $routeExists = Route::has($tab['route']);
            @endphp

            @if ($routeExists)
                <a
                    href="{{ route($tab['route'], $symposium) }}"
                    @class([
                        'inline-flex min-h-11 items-center border-b-2 px-2 py-2.5 text-sm font-medium transition-colors',
                        'border-brand-600 text-brand-700' => $isActive,
                        'border-transparent text-ink-muted hover:border-line hover:text-ink' => ! $isActive,
                    ])
                    @if ($isActive) aria-current="page" @endif
                >
                    {{ $tab['label'] }}
                </a>
            @else
                <span
                    class="inline-flex min-h-11 items-center gap-2 border-b-2 border-transparent px-2 py-2.5 text-sm font-medium text-ink-muted/60"
                    aria-disabled="true"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-md bg-canvas px-2 py-0.5 text-[11px] font-medium text-ink-muted">
                        Em breve
                    </span>
                </span>
            @endif
        @endforeach
    </nav>
</div>
