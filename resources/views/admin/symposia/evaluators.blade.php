<x-app-layout :title="'Avaliadores — '.$symposium->name">
    <x-sidebar :title="$symposium->name">
        <div class="space-y-6">
            <x-page-header title="Avaliadores do simpósio" :description="'Gerencie quem pode avaliar os trabalhos de '.$symposium->name">
                <x-slot:actions>
                    <a
                        href="{{ route('admin.evaluators.create') }}"
                        class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        Cadastrar novo avaliador
                    </a>
                </x-slot:actions>
            </x-page-header>

            <x-symposium-tabs :symposium="$symposium" active="evaluators" />

            @if ($symposium->status->isReadOnly())
                <x-alert type="warning" title="Simpósio encerrado" :dismissible="false">
                    O gerenciamento de avaliadores está em modo somente leitura.
                </x-alert>
            @endif

            <livewire:admin.symposia.symposium-evaluators-manager :symposium="$symposium" />
        </div>
    </x-sidebar>
</x-app-layout>
