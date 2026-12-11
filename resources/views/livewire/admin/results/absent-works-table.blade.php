<div>
    @if ($absentWorks->isNotEmpty())
        <section class="rounded-xl border border-card-line bg-card shadow-xs" aria-labelledby="absent-works-heading">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                <div>
                    <h2 id="absent-works-heading" class="font-display text-lg font-semibold text-ink">Trabalhos ausentes</h2>
                    <p class="text-sm text-ink-muted">Trabalhos declarados como ausentes e excluídos do ranking e do cálculo de progresso.</p>
                </div>
                <x-badge variant="danger" class="tabular-nums">
                    {{ $absentWorks->count() }} {{ $absentWorks->count() === 1 ? 'ausente' : 'ausentes' }}
                </x-badge>
            </header>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-canvas text-ink-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Código</th>
                            <th scope="col" class="px-4 py-3 font-medium">Trabalho</th>
                            <th scope="col" class="px-4 py-3 font-medium">Apresentadores</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($absentWorks as $work)
                            <tr wire:key="absent-work-{{ $work->id }}" class="break-inside-avoid">
                                <td class="px-4 py-4 text-ink-muted">{{ $work->code ?: '—' }}</td>
                                <th scope="row" class="px-4 py-4 font-medium text-ink">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.symposia.works.show', [$symposium, $work]) }}" class="hover:text-brand-700 hover:underline">{{ $work->title }}</a>
                                        <x-badge :variant="$work->normalizedPresentationType() ? 'brand' : 'neutral'">
                                            {{ $work->normalizedPresentationType() ?? 'Não informada' }}
                                        </x-badge>
                                    </div>
                                </th>
                                <td class="px-4 py-4 text-ink-muted">{{ $work->presenter_names ?: '—' }}</td>
                                <td class="px-4 py-4 text-right">
                                    <x-badge variant="danger">Ausente</x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
