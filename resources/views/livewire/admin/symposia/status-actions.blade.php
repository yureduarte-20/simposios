<div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
    @error('status')
        <x-alert type="danger" title="Ação não permitida" :dismissible="false">{{ $message }}</x-alert>
    @enderror

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="font-display text-lg font-semibold text-ink">Ciclo do simpósio</h3>
            @if ($symposium->status === \App\Enums\SymposiumStatus::Draft)
                <p class="mt-1 text-sm text-ink-muted tabular-nums">Pontuação: {{ $allocatedLabel }} / 10,00 — Restam {{ $remainingLabel }} pontos.</p>
            @elseif ($symposium->status === \App\Enums\SymposiumStatus::Active)
                <p class="mt-1 text-sm text-ink-muted">As avaliações estão abertas.</p>
            @else
                <p class="mt-1 text-sm text-ink-muted">Simpósio encerrado. As avaliações estão somente leitura.</p>
            @endif
        </div>

        @if ($symposium->status === \App\Enums\SymposiumStatus::Draft)
            <button type="button" wire:click="change('active')" @disabled(! $complete) class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover disabled:pointer-events-none disabled:opacity-50">
                Ativar simpósio
            </button>
        @elseif ($symposium->status === \App\Enums\SymposiumStatus::Active)
            <button type="button" x-on:click="window.confirmDialog({ title: 'Encerrar simpósio', description: 'As avaliações ficarão somente leitura. Deseja encerrar este simpósio?', acceptLabel: 'Encerrar', rejectLabel: 'Cancelar', accept: () => $wire.change('closed') })" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-danger/30 bg-danger-soft px-4 py-2.5 text-sm font-medium text-danger transition-colors hover:bg-danger hover:text-white">
                Encerrar simpósio
            </button>
        @else
            <x-badge variant="brand">Encerrado</x-badge>
        @endif
    </div>
</div>
