<section aria-label="Progresso das avaliações" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ([
        ['Trabalhos', $summary->totalWorks, null],
        ['Trabalhos avaliados', $summary->evaluatedWorks, 'Sem avaliador pendente'],
        ['Trabalhos pendentes', $summary->pendingWorks, 'Com avaliador pendente'],
        ['Trabalhos ausentes', $summary->absentWorks, 'Fora do cálculo de progresso'],
        ['Conclusão', $summary->completionPercent.'%', null],
        ['Atribuições', $summary->totalAssignments, null],
        ['Concluídas', $summary->completedEvaluations, null],
        ['Pendentes', $summary->pendingEvaluations, null],
    ] as [$label, $value, $hint])
        <article class="rounded-xl border border-card-line bg-card p-4 shadow-xs">
            <p class="text-sm text-ink-muted">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-ink-muted">{{ $hint }}</p>
            @endif
        </article>
    @endforeach
</section>
