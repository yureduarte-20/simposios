@php
    $flashMap = [
        'success' => 'success',
        'error' => 'error',
        'warning' => 'warning',
        'info' => 'info',
    ];

    $messages = [];

    foreach ($flashMap as $sessionKey => $toastType) {
        if (session()->has($sessionKey)) {
            $messages[] = [
                'type' => $toastType,
                'message' => (string) session($sessionKey),
            ];
        }
    }
@endphp

<div>
    <x-toast />

    @if ($messages !== [])
        <div
            x-data
            x-init="$nextTick(() => {
                @foreach ($messages as $item)
                    $dispatch('show-toast', @js($item));
                @endforeach
            })"
            class="sr-only"
            aria-hidden="true"
        ></div>
    @endif
</div>
