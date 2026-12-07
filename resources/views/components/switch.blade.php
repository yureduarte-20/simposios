@props([
    'id' => 'id_'.md5(\Illuminate\Support\Str::random()),
    'label' => null,
    'leftLabel' => null,
])

<div class="flex items-center gap-x-3">
    @if ($leftLabel)
        <label for="{{ $id }}" class="text-sm text-ink select-none">{{ $leftLabel }}</label>
    @endif

    <label for="{{ $id }}" class="relative inline-block h-6 w-11 shrink-0 cursor-pointer">
        <input {{ $attributes }} type="checkbox" id="{{ $id }}" class="peer sr-only">
        <span class="absolute inset-0 rounded-full bg-line transition-colors duration-200 ease-in-out peer-checked:bg-primary peer-disabled:pointer-events-none peer-disabled:opacity-50"></span>
        <span class="absolute start-0.5 top-1/2 size-5 -translate-y-1/2 rounded-full bg-surface shadow-xs transition-transform duration-200 ease-in-out peer-checked:translate-x-full"></span>
    </label>

    @if ($label)
        <label for="{{ $id }}" class="text-sm text-ink select-none">{{ $label }}</label>
    @endif
</div>
