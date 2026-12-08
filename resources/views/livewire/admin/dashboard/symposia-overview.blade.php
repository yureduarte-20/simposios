<div class="space-y-6">
    @if ($symposia->isEmpty())
        <x-empty-state title="Nenhum simpósio cadastrado" description="Cadastre um simpósio para configurar critérios, cadastrar trabalhos e acompanhar as avaliações.">
            <a href="{{ route('admin.symposia.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground">Cadastrar simpósio</a>
        </x-empty-state>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($symposia as $item)
                @php($symposium = $item['symposium'])
                @php($summary = $item['summary'])
                <article wire:key="symposium-card-{{ $symposium->id }}" class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-display text-lg font-semibold text-ink">{{ $symposium->name }}</h2>
                            <p class="mt-1 text-sm text-ink-muted">Edição {{ $symposium->edition }}</p>
                        </div>
                        <x-badge :variant="$symposium->status->badgeVariant()">{{ $symposium->status->label() }}</x-badge>
                    </div>
                    <div class="mt-5 flex items-center justify-between text-sm">
                        <span class="text-ink-muted">{{ $summary->totalWorks }} trabalhos · {{ $summary->completedEvaluations }}/{{ $summary->totalAssignments }} avaliações</span>
                        <span class="font-semibold tabular-nums text-ink">{{ $summary->completionPercent }}%</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-canvas" role="progressbar" aria-label="Conclusão das avaliações de {{ $symposium->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $summary->completionPercent }}">
                        <div class="h-full rounded-full bg-brand-600" style="width: {{ $summary->completionPercent }}%"></div>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <a href="{{ route('admin.symposia.show', $symposium) }}" class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 py-2 text-sm font-medium text-ink">Detalhes</a>
                        <a href="{{ route('admin.symposia.ranking', $symposium) }}" class="inline-flex min-h-11 items-center rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Resultados / Ranking</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
