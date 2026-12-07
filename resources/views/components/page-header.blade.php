@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div class="min-w-0 space-y-1">
        <h2 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
            {{ $title }}
        </h2>

        @if ($description)
            <p class="text-sm leading-relaxed text-ink-muted sm:text-base">
                {{ $description }}
            </p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
