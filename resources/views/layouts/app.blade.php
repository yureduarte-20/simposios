<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Painel' }} — {{ config('app.name', 'Simpósio') }}</title>

    <link href="{{ asset('fonts/font.css') }}" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-dvh bg-canvas text-ink antialiased selection:bg-brand-100 selection:text-brand-900">
    <x-impersonation-banner />
    {{ $slot }}
    @livewireScripts
    <x-flash />
    <x-confirm-dialog />
</body>

</html>