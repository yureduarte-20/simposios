<x-app-layout :title="'Editar: '.$symposium->name">
    <x-sidebar :title="'Editar: '.$symposium->name">
        <div class="space-y-6">
            <x-page-header
                :title="'Editar: '.$symposium->name"
                :description="'Edição '.$symposium->edition.' · '.$symposium->start_date->format('d/m/Y').' a '.$symposium->end_date->format('d/m/Y')"
            >
                <x-slot:actions>
                    <a
                        href="{{ route('admin.symposia.show', $symposium) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
                    >
                        Voltar ao simpósio
                    </a>
                </x-slot:actions>
            </x-page-header>

            <livewire:admin.symposia.symposium-form :symposium="$symposium" />
        </div>
    </x-sidebar>
</x-app-layout>
