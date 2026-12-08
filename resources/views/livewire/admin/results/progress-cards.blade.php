<section aria-label="Progresso das avaliações" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
    @foreach ([['Trabalhos', $summary->totalWorks], ['Atribuições', $summary->totalAssignments], ['Concluídas', $summary->completedEvaluations], ['Pendentes', $summary->pendingEvaluations], ['Conclusão', $summary->completionPercent.'%']] as [$label, $value])
        <article class="rounded-xl border border-card-line bg-card p-4 shadow-xs">
            <p class="text-sm text-ink-muted">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $value }}</p>
        </article>
    @endforeach
</section>
