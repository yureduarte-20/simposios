@props([
    'type' => 'button',
    'color' => 'primary',
    'size' => 'medium',
    'disabled' => false,
    'icon' => null,
    'iconPosition' => 'left',
    'fullWidth' => false,
])

@php
    $colorClasses = [
        'primary' => 'border-primary text-primary hover:bg-primary/10 focus:ring-primary',
        'secondary' => 'border-line text-ink-muted hover:bg-canvas hover:text-ink focus:ring-primary',
        'accent' => 'border-accent-600 text-accent-600 hover:bg-accent-50 focus:ring-accent-500',
        'success' => 'border-success text-success hover:bg-success-soft focus:ring-success',
        'danger' => 'border-danger text-danger hover:bg-danger-soft focus:ring-danger',
        'warning' => 'border-accent-600 text-accent-700 hover:bg-accent-50 focus:ring-accent-500',
        'light' => 'border-white text-white hover:bg-white/10',
        'dark' => 'border-ink text-ink hover:bg-ink/10 focus:ring-ink',
    ];

    $sizeClasses = [
        'small' => 'min-h-9 py-1.5 px-3 text-xs',
        'medium' => 'min-h-11 py-2.5 px-4 text-sm',
        'large' => 'min-h-12 py-3 px-5 text-base',
    ];

    $baseClasses = 'inline-flex items-center justify-center gap-x-2 font-medium rounded-lg border bg-transparent focus:outline-none disabled:opacity-50 disabled:pointer-events-none transition-colors duration-150';

    $classes = implode(' ', array_filter([
        $baseClasses,
        $colorClasses[$color] ?? $colorClasses['primary'],
        $sizeClasses[$size] ?? $sizeClasses['medium'],
        $fullWidth ? 'w-full' : '',
    ]));
@endphp

<button type="{{ $type }}" {{ $disabled ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon && $iconPosition === 'left')
        <span class="size-4 shrink-0">{{ $icon }}</span>
    @endif

    {{ $slot }}

    @if ($icon && $iconPosition === 'right')
        <span class="size-4 shrink-0">{{ $icon }}</span>
    @endif
</button>
