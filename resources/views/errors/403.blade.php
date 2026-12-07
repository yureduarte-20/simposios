@extends('layouts.guest')

@section('title', 'Acesso não autorizado')

@section('content')
<main class="flex min-h-dvh items-center justify-center px-5 py-12">
    <div class="w-full max-w-md rounded-xl border border-card-line bg-card p-6 shadow-xs sm:p-8">
        <div class="mb-4 inline-flex size-11 items-center justify-center rounded-lg bg-danger-soft text-danger">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 8v5" />
                <path d="M12 16.5h.01" />
            </svg>
        </div>

        <h1 class="font-display text-2xl font-semibold text-ink">
            Acesso não permitido
        </h1>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ $exception->getMessage() ?: 'Seu perfil atual não possui permissão para acessar esta área do sistema.' }}
        </p>

        @php
            $returnUrl = route('login');
            $returnLabel = 'Voltar para o login';

            if (auth()->check()) {
                if (auth()->user()->hasRole('admin')) {
                    $returnUrl = route('admin.dashboard');
                    $returnLabel = 'Ir para o painel administrativo';
                } elseif (auth()->user()->hasRole('evaluator')) {
                    $returnUrl = route('evaluator.works.index');
                    $returnLabel = 'Ir para Meus Trabalhos';
                }
            }
        @endphp

        <div class="mt-6">
            <a
                href="{{ $returnUrl }}"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary-hover focus:outline-none"
            >
                {{ $returnLabel }}
            </a>
        </div>
    </div>
</main>
@endsection
