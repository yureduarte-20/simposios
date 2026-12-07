<x-app-layout title="Simpósios">
    <x-sidebar title="Simpósios">
        <div class="space-y-6">
            <x-page-header
                title="Simpósios"
                description="Cadastre e acompanhe os eventos científicos, seus critérios de avaliação e trabalhos."
            >
                <x-slot:actions>
                    <a
                        href="{{ route('admin.symposia.create') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover"
                    >
                        Novo simpósio
                    </a>
                </x-slot:actions>
            </x-page-header>

            <livewire:admin.symposia.symposium-table />
        </div>
    </x-sidebar>
</x-app-layout>
