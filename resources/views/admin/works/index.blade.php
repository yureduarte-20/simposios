<x-app-layout :title="'Trabalhos — ' . $symposium->name">
    <x-sidebar :title="$symposium->name">
        <div class="space-y-3">
            <x-page-header title="Trabalhos" :description="'Trabalhos cadastrados em ' . $symposium->name">
                @if (!$symposium->status->isReadOnly())
                    <x-slot:actions>
                        <a href="{{ route('admin.symposia.qrcodes.print', $symposium) }}"
                            class="inline-flex min-h-11 items-center rounded-lg border border-line bg-surface px-4 py-2 text-sm font-medium text-ink">
                            Imprimir todos os QR Codes
                        </a>
                        <a href="{{ route('admin.symposia.works.create', $symposium) }}"
                            class="inline-flex min-h-11 items-center rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                            Novo trabalho
                        </a>
                    </x-slot:actions>
                @endif
            </x-page-header>

            <x-symposium-tabs :symposium="$symposium" active="works" />

            @if ($symposium->status->isReadOnly())
                <x-alert type="warning" title="Simpósio encerrado" :dismissible="false">
                    Os trabalhos estão em modo somente leitura.
                </x-alert>
            @endif

            <livewire:admin.works.work-table :symposium="$symposium" />
        </div>
    </x-sidebar>
</x-app-layout>