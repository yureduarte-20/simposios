@props([
    'label' => '',
    'id' => 'id_'.md5(\Illuminate\Support\Str::random()),
    'icon' => null,
])

@php
    $name = $attributes->wire('model')->value() ?: $attributes->get('name');
    $required = (bool) $attributes->get('required');
    $disabled = (bool) $attributes->get('disabled');
    $readonly = (bool) $attributes->get('readonly');
    $hasError = $name && $errors->has($name);

    $inputClasses = 'min-h-11 py-2.5 px-4 block w-full rounded-lg border text-base text-ink placeholder:text-ink-muted/60 focus:outline-none disabled:pointer-events-none disabled:opacity-60';
    $inputClasses .= $hasError
        ? ' pe-10 border-danger focus:border-danger focus:ring-danger'
        : ' border-line focus:border-primary focus:ring-primary';
    $inputClasses .= $disabled || $readonly ? ' bg-canvas text-ink-muted' : ' bg-surface';
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="mb-2 block text-sm font-medium text-ink">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <input
            id="{{ $id }}"
            {{ $attributes->except('class')->merge(['class' => $inputClasses]) }}
            @if ($hasError)
                aria-invalid="true"
                aria-describedby="{{ $id }}-error"
            @endif
        >

        @if ($hasError)
            <div class="pointer-events-none absolute inset-y-0 end-0 flex items-center pe-3">
                <svg class="size-4 shrink-0 text-danger" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" x2="12" y1="8" y2="12"></line>
                    <line x1="12" x2="12.01" y1="16" y2="16"></line>
                </svg>
            </div>
        @elseif ($icon)
            <div class="pointer-events-none absolute inset-y-0 end-0 flex items-center pe-3 text-ink-muted">
                <span class="size-4 shrink-0">{{ $icon }}</span>
            </div>
        @endif
    </div>

    @if ($name)
        @error($name)
            <p class="mt-2 text-sm font-medium text-danger" id="{{ $id }}-error" role="alert">
                {{ $message }}
            </p>
        @enderror
    @endif
</div>
