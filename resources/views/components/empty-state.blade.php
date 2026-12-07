@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-line bg-surface px-6 py-10 text-center']) }}>
    @if (isset($icon))
        <div class="mx-auto mb-3 flex size-11 items-center justify-center rounded-xl bg-canvas text-ink-muted">
            {{ $icon }}
        </div>
    @endif

    <h3 class="font-display text-lg font-semibold text-ink">
        {{ $title }}
    </h3>

    @if ($description)
        <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-ink-muted">
            {{ $description }}
        </p>
    @endif

    @if (isset($action) || trim($slot) !== '')
        <div class="mt-5 flex justify-center gap-2">
            {{ $action ?? $slot }}
        </div>
    @endif
</div>
