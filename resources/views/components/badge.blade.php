@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'neutral' => 'border-line bg-canvas text-ink-muted',
        'brand' => 'border-brand-200 bg-brand-50 text-brand-800',
        'accent' => 'border-accent-100 bg-accent-50 text-accent-700',
        'success' => 'border-brand-200 bg-success-soft text-success',
        'danger' => 'border-danger/20 bg-danger-soft text-danger',
    ];

    $variantClasses = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-medium {$variantClasses}"]) }}>
    {{ $slot }}
</span>
