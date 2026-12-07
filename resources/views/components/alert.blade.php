@props([
    'type' => 'info',
    'title' => '',
    'dismissible' => true,
    'icon' => null,
])

@php
    $typeClasses = [
        'info' => 'border-brand-200 bg-brand-50 text-brand-900',
        'success' => 'border-brand-200 bg-success-soft text-success',
        'warning' => 'border-accent-100 bg-accent-50 text-accent-700',
        'danger' => 'border-danger/20 bg-danger-soft text-danger',
        'neutral' => 'border-line bg-surface text-ink',
        'secondary' => 'border-line bg-surface text-ink',
    ];

    $defaultTitles = [
        'info' => 'Informação',
        'success' => 'Sucesso',
        'warning' => 'Atenção',
        'danger' => 'Erro',
        'neutral' => 'Aviso',
        'secondary' => 'Aviso',
    ];

    $typeClass = $typeClasses[$type] ?? $typeClasses['info'];
    $resolvedTitle = $title === false
        ? ''
        : ($title !== '' ? $title : ($defaultTitles[$type] ?? 'Aviso'));
@endphp

<div
    {{ $attributes->merge([
        'class' => "mt-2 flex items-start gap-3 rounded-lg border p-4 text-sm {$typeClass}",
        'role' => 'alert',
        'tabindex' => '-1',
        'aria-labelledby' => $resolvedTitle ? "alert-{$type}-label" : null,
    ]) }}
>
    @if ($icon)
        <div class="mt-0.5 size-5 shrink-0">
            {{ $icon }}
        </div>
    @endif

    <div class="flex-1 leading-relaxed">
        @if ($resolvedTitle)
            <span id="alert-{{ $type }}-label" class="mb-1 block font-semibold">{{ $resolvedTitle }}</span>
        @endif

        {{ $slot }}
    </div>

    @if ($dismissible)
        <button
            type="button"
            class="-mx-1.5 -my-1.5 ms-auto inline-flex size-8 items-center justify-center rounded-lg text-current/70 transition-colors hover:bg-black/5 hover:text-current focus:outline-none"
            aria-label="Fechar"
            @click="$el.parentElement.remove()"
        >
            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    @endif
</div>
