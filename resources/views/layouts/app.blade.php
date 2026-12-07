<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Painel') — {{ config('app.name', 'Simpósio') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-canvas text-ink antialiased selection:bg-brand-100 selection:text-brand-900">
    <header class="print:hidden sticky top-0 z-30 border-b border-line bg-surface">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8" aria-label="Navegação principal">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-ink focus:outline-none">
                <span class="flex size-9 items-center justify-center rounded-lg bg-brand-600 text-white">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <path d="M14 14h3v3h-3zM18 18h3v3h-3zM18 14h3" />
                    </svg>
                </span>
                <span class="font-display text-lg font-semibold tracking-tight text-ink">
                    Simpósio Acadêmico
                </span>
            </a>

            @auth
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-ink-muted">
                            {{ auth()->user()->hasRole('admin') ? 'Administrador' : 'Avaliador' }}
                        </p>
                    </div>

                    <span class="inline-flex items-center rounded-md border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700 sm:hidden">
                        {{ auth()->user()->hasRole('admin') ? 'Admin' : 'Avaliador' }}
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors hover:bg-canvas focus:outline-none"
                        >
                            Sair
                        </button>
                    </form>
                </div>
            @endauth
        </nav>
    </header>

    <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @yield('content')
    </main>
</body>
</html>
