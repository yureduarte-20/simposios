@props([
    'id' => 'id_'.md5(\Illuminate\Support\Str::random()),
    'timeout' => null,
])

@if ($errors->any())
    <div
        @if ($timeout) x-init="setTimeout(() => $el.remove(), {{ (int) $timeout }})" @endif
        class="rounded-lg border border-danger/25 bg-danger-soft p-4 text-sm text-danger"
        role="alert"
        tabindex="-1"
        aria-labelledby="{{ $id }}"
    >
        <div class="flex">
            <div class="shrink-0">
                <svg class="mt-0.5 size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="m15 9-6 6"></path>
                    <path d="m9 9 6 6"></path>
                </svg>
            </div>
            <div class="ms-3">
                <h3 id="{{ $id }}" class="text-sm font-semibold">
                    Verifique os dados informados.
                </h3>
                <div class="mt-2 text-sm">
                    <ul class="list-disc space-y-1 ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endif
