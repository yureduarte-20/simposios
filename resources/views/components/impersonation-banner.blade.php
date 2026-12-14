@php
    $impersonation = app(\App\Services\Auth\ImpersonationManager::class);
    $isImpersonating = auth()->check() && $impersonation->isImpersonating();
    $impersonator = $isImpersonating ? $impersonation->impersonator() : null;
@endphp

@if ($isImpersonating)
    <div
        role="status"
        class="print:hidden sticky top-0 z-50 border-b border-accent-500/40 bg-accent-100 text-ink shadow-xs"
    >
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2.5 text-sm">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-accent-500/20 text-accent-700" aria-hidden="true">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m17 11 2 2 4-4" />
                    </svg>
                </span>
                <p class="truncate">
                    Acessando como <strong>{{ auth()->user()->name }}</strong>
                    @if ($impersonator)
                        <span class="hidden text-ink-muted sm:inline">(Admin: {{ $impersonator->name }})</span>
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('impersonate.leave') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-accent-600/30 bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors hover:bg-canvas focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                    Voltar para Admin
                </button>
            </form>
        </div>
    </div>
@endif
