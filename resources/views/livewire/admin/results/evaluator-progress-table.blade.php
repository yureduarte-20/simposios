<section class="rounded-xl border border-card-line bg-card shadow-xs">
    <div class="border-b border-line px-5 py-4">
        <h2 class="font-display text-lg font-semibold text-ink">Progresso por avaliador</h2>
    </div>
    @if ($evaluators->isEmpty())
        <p class="px-5 py-6 text-sm text-ink-muted">Ainda não há trabalhos distribuídos para avaliadores.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-left text-sm">
                <thead class="bg-canvas text-ink-muted"><tr><th class="px-5 py-3 font-medium">Avaliador</th><th class="px-5 py-3 text-right font-medium">Atribuídos</th><th class="px-5 py-3 text-right font-medium">Concluídos</th><th class="px-5 py-3 text-right font-medium">Pendentes</th></tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach ($evaluators as $evaluator)
                        <tr wire:key="evaluator-progress-{{ $loop->index }}"><th scope="row" class="px-5 py-3 font-medium text-ink">{{ $evaluator->name }}</th><td class="px-5 py-3 text-right tabular-nums">{{ $evaluator->assigned }}</td><td class="px-5 py-3 text-right tabular-nums">{{ $evaluator->completed }}</td><td class="px-5 py-3 text-right tabular-nums">{{ $evaluator->pending }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
