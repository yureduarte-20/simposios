<x-app-layout title="Painel Administrativo">
    <x-sidebar title="Painel Administrativo">
        <div class="space-y-6">
            <x-page-header title="Painel Administrativo" description="Acompanhe o progresso dos simpósios e acesse os resultados.">
                <x-slot:actions>
                    <a href="{{ route('admin.symposia.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground">Novo simpósio</a>
                </x-slot:actions>
            </x-page-header>
            <livewire:admin.dashboard.symposia-overview />
        </div>
    </x-sidebar>
</x-app-layout>
