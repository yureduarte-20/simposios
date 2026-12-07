@extends('layouts.app')

@section('title', 'Meus Trabalhos')

@section('content')
<div class="space-y-5">
    <div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-8">
        <div class="max-w-2xl space-y-2">
            <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                Meus Trabalhos
            </h1>
            <p class="text-sm leading-relaxed text-ink-muted sm:text-base">
                Aqui serão listados os trabalhos atribuídos à sua avaliação. Você também pode apontar a câmera do celular diretamente para o QR Code do apresentador para abrir o formulário de avaliação.
            </p>
        </div>
    </div>
</div>
@endsection
