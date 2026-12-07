<x-app-layout title="Novo simpósio">
    <x-sidebar title="Novo simpósio">
        <div class="space-y-6">
            <x-page-header
                title="Novo simpósio"
                description="O evento é criado inicialmente em rascunho para configuração dos critérios e trabalhos."
            >
                <x-slot:actions>
                    <a
                        href="{{ route('admin.symposia.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        Voltar para listagem
                    </a>
                </x-slot:actions>
            </x-page-header>

            <livewire:admin.symposia.symposium-form />
        </div>
    </x-sidebar>
</x-app-layout>
