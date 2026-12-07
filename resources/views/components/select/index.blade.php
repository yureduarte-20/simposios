@props([
    'id' => 'id_'.md5(\Illuminate\Support\Str::random()),
    'placeholder' => 'Selecione uma opção',
    'label' => null,
    'options' => [],
])

@php
    $name = $attributes->wire('model')->value() ?: $attributes->get('name');
    $hasError = $name && $errors->has($name);

    $commonToggleClasses = 'hs-select-disabled:pointer-events-none hs-select-disabled:opacity-50 relative min-h-11 py-2.5 px-4 pe-9 flex text-nowrap w-full cursor-pointer bg-surface border rounded-lg text-start text-base text-ink focus:outline-none';
    $commonToggleClasses .= $hasError
        ? ' border-danger focus:border-danger focus:ring-danger'
        : ' border-line focus:border-primary focus:ring-2 focus:ring-primary';

    $defaultOptions = array_merge([
        'placeholder' => $placeholder,
        'toggleTag' => '<button type="button" aria-expanded="false"></button>',
        'hasSearch' => true,
        'minSearchLength' => 3,
        'searchPlaceholder' => 'Buscar...',
        'searchClasses' => 'block w-full text-base border-line bg-surface text-ink placeholder:text-ink-muted/60 rounded-lg focus:border-primary focus:ring-primary before:absolute before:inset-0 before:z-1 py-2 px-3',
        'searchWrapperClasses' => 'bg-surface p-2 -mx-1 sticky top-0',
        'toggleClasses' => trim($commonToggleClasses),
        'dropdownClasses' => 'mt-2 z-50 w-full max-h-72 p-1 space-y-0.5 bg-surface border border-line rounded-lg shadow-lg overflow-hidden overflow-y-auto [&::-webkit-scrollbar]:w-2 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-track]:bg-canvas [&::-webkit-scrollbar-thumb]:bg-line',
        'optionClasses' => 'py-2 px-4 w-full text-sm text-ink cursor-pointer hover:bg-canvas rounded-lg focus:outline-none focus:bg-canvas hs-select-disabled:pointer-events-none hs-select-disabled:opacity-50',
        'optionTemplate' => '<div class="flex justify-between items-center w-full"><span data-title></span><span class="hidden hs-selected:block"><svg class="shrink-0 size-3.5 text-primary" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span></div>',
        'extraMarkup' => '<div class="absolute top-1/2 end-3 -translate-y-1/2"><svg class="shrink-0 size-3.5 text-ink-muted" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg></div>',
    ], $options);
@endphp

<div wire:ignore.self id="container-{{ $id }}" {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="mb-2 block text-sm font-medium text-ink">{{ $label }}</label>
    @endif

    <select
        x-init="window.initPreline && window.initPreline()"
        {{ $attributes->except('class') }}
        id="{{ $id }}"
        data-hs-select='@json($defaultOptions)'
        class="hidden"
    >
        {{ $slot }}
    </select>

    @if ($name)
        @error($name)
            <p class="mt-2 text-sm font-medium text-danger" role="alert">{{ $message }}</p>
        @enderror
    @endif
</div>
