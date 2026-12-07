@extends('layouts.guest')

@section('title', 'Entrar')

@section('content')
<div class="min-h-dvh lg:grid lg:grid-cols-12">
    {{-- Cabeçalho compacto Mobile-First para leitura rápida em campo --}}
    <header class="bg-brand-600 px-5 py-5 text-white lg:hidden">
        <div class="mx-auto flex max-w-md items-center gap-3">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-white/15 ring-1 ring-white/25">
                <svg class="size-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                    <path d="M14 14h3v3h-3zM18 18h3v3h-3zM18 14h3" />
                </svg>
            </div>
            <div>
                <h1 class="font-display text-xl leading-tight font-semibold text-white">
                    Avaliação de Simpósios
                </h1>
                <p class="text-sm text-brand-100">
                    Acesso para avaliadores e organização
                </p>
            </div>
        </div>
    </header>

    {{-- Painel institucional Desktop --}}
    <aside class="relative hidden overflow-hidden bg-brand-600 px-12 py-12 text-white lg:col-span-5 lg:flex lg:flex-col lg:justify-between xl:px-16">
        {{-- Padrão geométrico discreto remetendo a grade de QR Code --}}
        <svg class="pointer-events-none absolute -right-16 -bottom-16 size-80 text-white/10" viewBox="0 0 160 160" fill="currentColor" aria-hidden="true">
            <rect x="12" y="12" width="36" height="36" rx="4" />
            <rect x="20" y="20" width="20" height="20" rx="2" class="fill-brand-600" />
            <rect x="25" y="25" width="10" height="10" rx="1" />
            <rect x="112" y="12" width="36" height="36" rx="4" />
            <rect x="120" y="20" width="20" height="20" rx="2" class="fill-brand-600" />
            <rect x="125" y="25" width="10" height="10" rx="1" />
            <rect x="12" y="112" width="36" height="36" rx="4" />
            <rect x="20" y="120" width="20" height="20" rx="2" class="fill-brand-600" />
            <rect x="25" y="125" width="10" height="10" rx="1" />
            <rect x="64" y="24" width="12" height="12" rx="2" />
            <rect x="84" y="44" width="12" height="12" rx="2" />
            <rect x="64" y="64" width="24" height="24" rx="3" />
            <rect x="104" y="72" width="16" height="16" rx="2" />
            <rect x="72" y="108" width="16" height="16" rx="2" />
            <rect x="108" y="108" width="32" height="32" rx="4" />
        </svg>

        <div class="relative z-10 flex items-center gap-3">
            <div class="flex size-11 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                <svg class="size-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                    <path d="M14 14h3v3h-3zM18 18h3v3h-3zM18 14h3" />
                </svg>
            </div>
            <span class="text-base font-semibold tracking-tight text-white">
                Sistema de Avaliação de Simpósios
            </span>
        </div>

        <div class="relative z-10 my-auto max-w-md py-12">
            <h1 class="font-display text-4xl leading-[1.15] font-semibold tracking-tight text-white">
                Avaliação presencial de trabalhos acadêmicos
            </h1>
            <p class="mt-5 text-base leading-relaxed text-brand-100">
                Consulte os trabalhos atribuídos à sua banca, leia o QR Code do apresentador e registre as notas dos critérios diretamente pelo celular.
            </p>
        </div>

        <div class="relative z-10 border-t border-white/15 pt-6 text-sm text-brand-100">
            Acesso restrito a avaliadores e coordenadores credenciados pela comissão organizadora.
        </div>
    </aside>

    {{-- Área do formulário --}}
    <main class="flex flex-1 items-start justify-center px-5 py-8 sm:px-8 lg:col-span-7 lg:items-center lg:py-12">
        <div class="w-full max-w-md">
            <div class="mb-6">
                <h2 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                    Acesse sua conta
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                    Informe seu e-mail e senha cadastrados para continuar.
                </p>
            </div>

            <div class="rounded-xl border border-card-line bg-card p-6 shadow-xs sm:p-8">
                <livewire:auth.login-form />
            </div>

            <p class="mt-6 text-sm text-ink-muted">
                Não possui acesso ou esqueceu suas credenciais? Solicite suporte à coordenação do evento.
            </p>
        </div>
    </main>
</div>
@endsection
