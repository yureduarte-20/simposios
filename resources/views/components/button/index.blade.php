@props([
    'type' => 'button',
    'color' => 'primary',
    'size' => 'medium',
    'disabled' => false,
    'icon' => null,
    'iconPosition' => 'left',
    'fullWidth' => false,
    'label' => null,
])

@php
    $colorClasses = [
        'primary' => 'border-transparent bg-primary hover:bg-primary-hover text-primary-foreground',
        'secondary' => 'border-line bg-surface hover:bg-canvas text-ink',
        'accent' => 'border-transparent bg-accent-500 hover:bg-accent-600 text-white',
        'success' => 'border-transparent bg-success hover:bg-brand-700 text-white',
        'danger' => 'border-transparent bg-danger hover:bg-destructive-hover text-white',
        'warning' => 'border-transparent bg-accent-600 hover:bg-accent-700 text-white',
        'light' => 'border-line bg-surface hover:bg-canvas text-ink',
        'dark' => 'border-transparent bg-ink hover:bg-ink/90 text-white',
    ];

    $sizeClasses = [
        'small' => 'min-h-9 py-1.5 px-3 text-xs',
        'medium' => 'min-h-11 py-2.5 px-4 text-sm',
        'large' => 'min-h-12 py-3 px-5 text-base',
    ];

    $baseClasses = 'inline-flex items-center justify-center gap-x-2 font-medium rounded-lg border focus:outline-none disabled:opacity-50 disabled:pointer-events-none transition-colors duration-150';

    $classes = implode(' ', array_filter([
        $baseClasses,
        $colorClasses[$color] ?? $colorClasses['primary'],
        $sizeClasses[$size] ?? $sizeClasses['medium'],
        $fullWidth ? 'w-full' : '',
    ]));
@endphp

<button x-data type="{{ $type }}" {{ $disabled ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon && $iconPosition === 'left')
        <span class="size-4 shrink-0">{{ $icon }}</span>
    @endif

    {{ $label ?? $slot }}

    @if ($icon && $iconPosition === 'right')
        <span class="size-4 shrink-0">{{ $icon }}</span>
    @endif
</button>
