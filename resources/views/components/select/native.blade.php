@props([
    'id' => 'select_'.md5(\Illuminate\Support\Str::random()),
    'label' => null,
])

@php
    $name = $attributes->wire('model')->value() ?: $attributes->get('name');
    $hasError = $name && $errors->has($name);
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="mb-2 block text-sm font-medium text-ink">{{ $label }}</label>
    @endif

    <select
        id="{{ $id }}"
        {{ $attributes->except('class')->class([
            'min-h-11 py-2.5 px-4 pe-9 block w-full rounded-lg border bg-surface text-base text-ink focus:outline-none disabled:opacity-60 disabled:pointer-events-none',
            'border-danger focus:border-danger focus:ring-danger' => $hasError,
            'border-line focus:border-primary focus:ring-primary' => ! $hasError,
        ]) }}
        @if ($hasError)
            aria-invalid="true"
            aria-describedby="{{ $id }}-error"
        @endif
    >
        {{ $slot }}
    </select>

    @if ($name)
        @error($name)
            <p class="mt-2 text-sm font-medium text-danger" id="{{ $id }}-error" role="alert">{{ $message }}</p>
        @enderror
    @endif
</div>
