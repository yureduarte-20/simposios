<section aria-label="Distribuição de trabalhos" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <article class="break-inside-avoid rounded-xl border border-card-line bg-card shadow-xs">
        <div class="border-b border-line px-5 py-4">
            <h2 class="font-display text-lg font-semibold text-ink">Trabalhos por área temática</h2>
            <p class="mt-1 text-xs text-ink-muted">
                @if ($distributions->totalWorks === 0)
                    Nenhum trabalho cadastrado neste simpósio.
                @else
                    {{ $distributions->totalWorks }} {{ $distributions->totalWorks === 1 ? 'trabalho' : 'trabalhos' }} em {{ $distributions->byThematicArea->count() }} {{ $distributions->byThematicArea->count() === 1 ? 'área temática' : 'áreas temáticas' }}
                @endif
            </p>
        </div>

        <div class="p-5">
            @if ($distributions->totalWorks === 0)
                <p class="py-6 text-sm text-ink-muted">Cadastre trabalhos para visualizar a distribuição por área temática.</p>
            @else
                <div
                    wire:ignore
                    x-data="resultsDistributionChart(@js(array_merge($thematicAreaChart, ['color' => '#0B5D4B', 'seriesName' => 'Trabalhos'])))"
                    role="img"
                    aria-label="Gráfico de distribuição de trabalhos por área temática"
                >
                    <div x-ref="chart" class="w-full"></div>
                </div>
            @endif
        </div>
    </article>

    <article class="break-inside-avoid rounded-xl border border-card-line bg-card shadow-xs">
        <div class="border-b border-line px-5 py-4">
            <h2 class="font-display text-lg font-semibold text-ink">Trabalhos por local</h2>
            <p class="mt-1 text-xs text-ink-muted">
                @if ($distributions->totalWorks === 0)
                    Nenhum trabalho cadastrado neste simpósio.
                @else
                    {{ $distributions->totalWorks }} {{ $distributions->totalWorks === 1 ? 'trabalho' : 'trabalhos' }} em {{ $distributions->byLocation->count() }} {{ $distributions->byLocation->count() === 1 ? 'local' : 'locais' }}
                @endif
            </p>
        </div>

        <div class="p-5">
            @if ($distributions->totalWorks === 0)
                <p class="py-6 text-sm text-ink-muted">Cadastre trabalhos para visualizar a distribuição por local.</p>
            @else
                <div
                    wire:ignore
                    x-data="resultsDistributionChart(@js(array_merge($locationChart, ['color' => '#C98A1B', 'seriesName' => 'Trabalhos'])))"
                    role="img"
                    aria-label="Gráfico de distribuição de trabalhos por local"
                >
                    <div x-ref="chart" class="w-full"></div>
                </div>
            @endif
        </div>
    </article>
</section>
