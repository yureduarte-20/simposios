@props([
    'type' => 'info',
    'duration' => 5000,
    'position' => 'right',
])

<div
    x-data="toast({
        type: '{{ $type }}',
        duration: {{ $duration }},
        position: '{{ $position }}'
    })"
    x-init="init()"
    x-on:show-toast.window="open($event.detail)"
    :class="{
        'right-4': position === 'right',
        'left-4': position === 'left',
        'left-1/2 -translate-x-1/2': position === 'center'
    }"
    class="print:hidden fixed top-5 z-50 space-y-2"
>
    <template x-for="not in notifications" :key="not.id">
        <div
            x-bind:class="`max-w-sm rounded-xl text-sm text-white shadow-lg ${getBgClass(not.id)}`"
            role="alert"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-x-full"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-full"
            tabindex="-1"
        >
            <div class="flex items-start gap-3 p-4">
                <span x-text="not.message" class="leading-snug"></span>
                <button
                    x-on:click="close(not.id)"
                    type="button"
                    class="ms-auto inline-flex size-6 shrink-0 items-center justify-center rounded-lg text-white/75 transition-colors hover:text-white focus:outline-none"
                    aria-label="Fechar"
                >
                    <span class="sr-only">Fechar</span>
                    <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
        </div>
    </template>
</div>
