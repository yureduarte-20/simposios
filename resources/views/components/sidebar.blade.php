@props(['active' => null, 'title' => null])

@php
    $user = auth()->user();
    $userInitial = $user ? mb_strtoupper(mb_substr($user->name, 0, 1)) : 'U';
    $roleLabel = $user?->hasRole('admin') ? 'Administrador' : 'Avaliador';
@endphp

<div
    x-data="{
        sidebarOpen: window.innerWidth >= 768,
        isMobile: window.innerWidth < 768
    }"
    x-init="window.addEventListener('resize', () => {
        sidebarOpen = window.innerWidth >= 768;
        isMobile = window.innerWidth < 768;
    })"
    class="flex min-h-dvh bg-canvas text-ink print:block print:min-h-0"
>
    {{-- Sidebar --}}
    <aside
        x-show="sidebarOpen"
        x-transition:enter="transition ease-in-out duration-200"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in-out duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        :class="{
            'fixed inset-y-0 left-0 z-50 w-72 shadow-xl': isMobile,
            'sticky top-0 w-64 shrink-0': !isMobile
        }"
        class="print:hidden flex h-dvh flex-col border-r border-line bg-surface"
        aria-label="Menu lateral"
    >
        {{-- Cabeçalho da Sidebar --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-lg focus:outline-none">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white">
                    <x-application-logo class="size-5" />
                </span>
                <div class="leading-tight">
                    <span class="block font-display text-lg font-semibold tracking-tight text-ink">
                        Simpósio
                    </span>
                    <span class="block text-xs text-ink-muted">
                        Avaliação Acadêmica
                    </span>
                </div>
            </a>

            <button
                type="button"
                @click="sidebarOpen = false"
                class="inline-flex size-10 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-canvas hover:text-ink focus:outline-none md:hidden"
                aria-label="Fechar menu"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Navegação Contextual --}}
        <nav class="flex-1 overflow-y-auto px-3 py-5" aria-label="Navegação principal">
            @role('admin')
                <div class="space-y-1.5">
                    <p class="px-3 pb-1 text-xs font-medium text-ink-muted">
                        Gestão do evento
                    </p>

                    <a
                        href="{{ route('admin.dashboard') }}"
                        @class([
                            'flex min-h-11 items-center gap-3 rounded-lg border-l-4 px-3 py-2.5 text-sm font-medium transition-colors',
                            'border-brand-600 bg-brand-50 text-brand-800' => request()->routeIs('admin.dashboard'),
                            'border-transparent text-ink-muted hover:bg-canvas hover:text-ink' => ! request()->routeIs('admin.dashboard'),
                        ])
                    >
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0 7-7 7 7M5 10v10a1 1 0 0 0 1 1h3m10-11 2 2m-2-2v10a1 1 0 0 1-1 1h-3m-6 0a1 1 0 0 0 1-1v-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4a1 1 0 0 0 1 1m-6 0h6" />
                        </svg>
                        <span>Painel</span>
                    </a>

                    @if (Route::has('admin.symposia.index'))
                        <a
                            href="{{ route('admin.symposia.index') }}"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-lg border-l-4 px-3 py-2.5 text-sm font-medium transition-colors',
                                'border-brand-600 bg-brand-50 text-brand-800' => request()->routeIs('admin.symposia.*'),
                                'border-transparent text-ink-muted hover:bg-canvas hover:text-ink' => ! request()->routeIs('admin.symposia.*'),
                            ])
                        >
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="17" rx="2" />
                                <path stroke-linecap="round" d="M8 2v4M16 2v4M3 10h18" />
                            </svg>
                            <span>Simpósios</span>
                        </a>
                    @else
                        <div
                            class="flex min-h-11 items-center justify-between gap-2 rounded-lg border-l-4 border-transparent px-3 py-2.5 text-sm font-medium text-ink-muted/70"
                            aria-disabled="true"
                        >
                            <span class="flex items-center gap-3">
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="17" rx="2" />
                                    <path stroke-linecap="round" d="M8 2v4M16 2v4M3 10h18" />
                                </svg>
                                <span>Simpósios</span>
                            </span>
                            <span class="rounded-md bg-canvas px-2 py-0.5 text-[11px] font-medium text-ink-muted">
                                Em breve
                            </span>
                        </div>
                    @endif

                    @if (Route::has('admin.evaluators.index'))
                        <a
                            href="{{ route('admin.evaluators.index') }}"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-lg border-l-4 px-3 py-2.5 text-sm font-medium transition-colors',
                                'border-brand-600 bg-brand-50 text-brand-800' => request()->routeIs('admin.evaluators.*'),
                                'border-transparent text-ink-muted hover:bg-canvas hover:text-ink' => ! request()->routeIs('admin.evaluators.*'),
                            ])
                        >
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            <span>Avaliadores</span>
                        </a>
                    @else
                        <div
                            class="flex min-h-11 items-center justify-between gap-2 rounded-lg border-l-4 border-transparent px-3 py-2.5 text-sm font-medium text-ink-muted/70"
                            aria-disabled="true"
                        >
                            <span class="flex items-center gap-3">
                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                                <span>Avaliadores</span>
                            </span>
                            <span class="rounded-md bg-canvas px-2 py-0.5 text-[11px] font-medium text-ink-muted">
                                Em breve
                            </span>
                        </div>
                    @endif
                </div>
            @endrole

            @role('evaluator')
                <div class="space-y-1.5">
                    <p class="px-3 pb-1 text-xs font-medium text-ink-muted">
                        Avaliação
                    </p>

                    <a
                        href="{{ route('evaluator.works.index') }}"
                        @class([
                            'flex min-h-11 items-center gap-3 rounded-lg border-l-4 px-3 py-2.5 text-sm font-medium transition-colors',
                            'border-brand-600 bg-brand-50 text-brand-800' => request()->routeIs('evaluator.works.*'),
                            'border-transparent text-ink-muted hover:bg-canvas hover:text-ink' => ! request()->routeIs('evaluator.works.*'),
                        ])
                    >
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                            <rect x="9" y="3" width="6" height="4" rx="1" />
                            <path stroke-linecap="round" d="M9 12h6M9 16h4" />
                        </svg>
                        <span>Meus Trabalhos</span>
                    </a>

                    <div class="mt-4 rounded-lg border border-brand-200 bg-brand-50 p-3.5 text-xs leading-relaxed text-brand-800">
                        <div class="mb-1.5 flex items-center gap-2 font-semibold text-brand-900">
                            <x-application-logo class="size-4 shrink-0 text-brand-600" />
                            <span>Avaliação presencial</span>
                        </div>
                        <p>
                            Escaneie o QR Code do apresentador com a câmera do celular para abrir a ficha de avaliação.
                        </p>
                    </div>
                </div>
            @endrole
        </nav>

        {{-- Rodapé da Sidebar --}}
        @auth
            <div class="shrink-0 border-t border-line p-4">
                <div class="flex items-center gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white">
                        {{ $userInitial }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink">
                            {{ $user->name }}
                        </p>
                        <p class="truncate text-xs text-ink-muted">
                            {{ $user->email }}
                        </p>
                    </div>
                </div>

                <div class="mt-2.5">
                    <span class="inline-flex items-center rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">
                        {{ $roleLabel }}
                    </span>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-line bg-surface px-3 py-2 text-sm font-medium text-ink transition-colors hover:bg-canvas focus:outline-none"
                    >
                        <svg class="size-4 shrink-0 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0-4-4m4 4H7m6 4v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1" />
                        </svg>
                        <span>Sair do sistema</span>
                    </button>
                </form>
            </div>
        @endauth
    </aside>

    {{-- Área Principal --}}
    <div class="relative z-10 flex min-w-0 flex-1 flex-col">
        {{-- Topbar --}}
        <header class="print:hidden sticky top-0 z-30 border-b border-line bg-surface">
            <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-canvas hover:text-ink focus:outline-none md:hidden"
                        aria-label="Abrir menu"
                    >
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @if (isset($header) || $title)
                        <h1 class="truncate font-display text-lg font-semibold tracking-tight text-ink sm:text-xl">
                            {{ $header ?? $title }}
                        </h1>
                    @endif
                </div>

                @auth
                    <div class="flex shrink-0 items-center gap-3">
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button
                                    type="button"
                                    class="flex min-h-10 items-center gap-2 rounded-full px-1.5 py-1 text-sm transition-colors hover:bg-canvas focus:outline-none"
                                >
                                    <span class="flex size-8 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white">
                                        {{ $userInitial }}
                                    </span>
                                    <span class="hidden text-left sm:block">
                                        <span class="block max-w-40 truncate text-sm font-medium text-ink">
                                            {{ $user->name }}
                                        </span>
                                    </span>
                                    <svg class="size-4 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="border-b border-line px-4 py-2.5">
                                    <p class="truncate text-sm font-medium text-ink">{{ $user->name }}</p>
                                    <p class="text-xs text-ink-muted">{{ $roleLabel }}</p>
                                </div>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="block w-full px-4 py-2 text-start text-sm text-ink transition-colors hover:bg-canvas focus:bg-canvas focus:outline-none"
                                    >
                                        Sair do sistema
                                    </button>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                @endauth
            </div>
        </header>

        {{-- Conteúdo da Página --}}
        <main class="flex-1 overflow-y-auto print:overflow-visible">
            <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 print:max-w-none print:p-0">
                {{ $slot }}
            </div>
        </main>
    </div>

    {{-- Overlay Mobile --}}
    <div
        x-show="sidebarOpen && isMobile"
        x-cloak
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="print:hidden fixed inset-0 z-40 bg-ink/40 backdrop-blur-[1px] md:hidden"
        aria-hidden="true"
    ></div>
</div>
