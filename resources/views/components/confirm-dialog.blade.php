@props(['name' => 'confirm-dialog', 'show' => false, 'maxWidth' => '2xl', 'id' => '_'.md5(\Illuminate\Support\Str::random())])

@php
    $maxWidthClass = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ][$maxWidth] ?? 'sm:max-w-2xl';
@endphp

<div
    wire:ignore
    x-data="{
        show: @js($show),
        title: '',
        description: '',
        timeout: null,
        acceptCallback: () => {},
        rejectCallback: () => {},
        rejectLabel: 'Cancelar',
        acceptLabel: 'Confirmar',
        openModal({ title = '', description = '', accept = () => {}, reject = () => {}, acceptLabel, rejectLabel }) {
            this.show = true;
            if (typeof accept == 'function') this.acceptCallback = accept;
            if (typeof reject == 'function') this.rejectCallback = reject;
            this.title = title;
            this.description = description;
            if (acceptLabel) this.acceptLabel = acceptLabel;
            if (rejectLabel) this.rejectLabel = rejectLabel;
        },
        accept() {
            this.acceptCallback();
            this.resetTransition();
        },
        reject() {
            this.rejectCallback();
            this.resetTransition();
        },
        resetTransition() {
            this.show = false;
            this.timeout = setTimeout(() => this.reset(), 300);
        },
        reset() {
            this.show = false;
            this.acceptCallback = () => {};
            this.rejectCallback = () => {};
            this.title = '';
            this.description = '';
            this.acceptLabel = 'Confirmar';
            this.rejectLabel = 'Cancelar';
            if (this.timeout) clearTimeout(this.timeout);
        },
        focusables() {
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])';
            return [...$el.querySelectorAll(selector)].filter(el => !el.hasAttribute('disabled'));
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1 },
    }"
    x-init="$watch('show', value => {
        if (value) {
            document.body.classList.add('overflow-y-hidden');
            {{ $attributes->has('focusable') ? 'setTimeout(() => firstFocusable()?.focus(), 100)' : '' }}
        } else {
            document.body.classList.remove('overflow-y-hidden');
        }
    })"
    x-on:open-modal.window="$event.detail.name == '{{ $name }}' && openModal($event.detail)"
    x-on:close-modal.window="$event.detail.name == '{{ $name }}' ? show = false : null"
    x-on:accept-modal.window="$event.detail.name == '{{ $name }}' && accept()"
    x-on:reject-modal.window="$event.detail.name == '{{ $name }}' && reject()"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
    x-show="show"
    class="print:hidden fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0"
    style="display: {{ $show ? 'block' : 'none' }};"
>
    <div
        x-show="show"
        class="fixed inset-0 bg-ink/50 backdrop-blur-[1px] transition-opacity"
        x-on:click="resetTransition()"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    ></div>

    <div
        x-show="show"
        class="relative z-10 mb-6 overflow-hidden rounded-lg transition-all sm:mx-auto sm:w-full {{ $maxWidthClass }}"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    >
        <div class="m-3 sm:mx-auto sm:w-full sm:max-w-lg">
            <div class="pointer-events-auto flex flex-col rounded-xl border border-line bg-surface shadow-xl">
                <div class="flex items-center justify-between border-b border-line px-4 py-3">
                    <h3 id="{{ $id }}-label" class="font-display text-lg font-semibold text-ink" x-text="title"></h3>
                    <button
                        type="button"
                        class="inline-flex size-8 items-center justify-center rounded-full border border-transparent bg-canvas text-ink-muted transition-colors hover:bg-line/50 hover:text-ink focus:outline-none"
                        aria-label="Fechar"
                        x-on:click="resetTransition()"
                    >
                        <span class="sr-only">Fechar</span>
                        <svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18"></path>
                            <path d="m6 6 12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="overflow-y-auto p-4">
                    <p class="mt-1 text-sm leading-relaxed text-ink-muted" x-text="description"></p>
                </div>

                <div class="flex items-center justify-end gap-x-2 border-t border-line px-4 py-3">
                    <x-button color="secondary" x-on:click="reject()" x-text="rejectLabel" />
                    <x-button color="primary" type="button" x-on:click="accept()" x-text="acceptLabel" />
                </div>
            </div>
        </div>
    </div>
</div>
