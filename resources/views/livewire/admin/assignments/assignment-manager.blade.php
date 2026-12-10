<div class="space-y-6">
    @error('form')<x-alert type="danger" title="Ação não permitida" :dismissible="false">{{ $message }}</x-alert>@enderror
    @error('selection')<x-alert type="danger" title="Distribuição não salva" :dismissible="false">{{ $message }}</x-alert>@enderror
    <div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Modo de distribuição">
            <button type="button" wire:click="$set('mode', 'evaluator')" @class(['min-h-11 rounded-lg px-4 text-sm font-medium', 'bg-primary text-primary-foreground' => $mode === 'evaluator', 'border border-line text-ink' => $mode !== 'evaluator'])>Por avaliador</button>
            <button type="button" wire:click="$set('mode', 'work')" @class(['min-h-11 rounded-lg px-4 text-sm font-medium', 'bg-primary text-primary-foreground' => $mode === 'work', 'border border-line text-ink' => $mode !== 'work'])>Por trabalho</button>
        </div>
        @if ($mode === 'evaluator')
            <div class="mt-5 space-y-4">
                <x-select.native wire:model.live="evaluatorId" id="assignment-evaluator" label="Avaliador"><option value="">Selecione um avaliador</option>@foreach ($evaluators as $evaluator)<option value="{{ $evaluator->id }}">{{ $evaluator->name }}{{ $evaluator->is_active ? '' : ' (inativo — vínculo existente)' }}</option>@endforeach</x-select.native>
                <x-input wire:model.live.debounce.250ms="search" id="assignment-work-search" type="search" label="Buscar trabalho" placeholder="Código ou título" />
                <div class="max-h-96 space-y-1 overflow-y-auto rounded-lg border border-line p-2">@forelse ($works as $work)<label wire:key="assignment-work-{{ $work->id }}" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-3 hover:bg-canvas"><input type="checkbox" wire:model="selectedWorkIds" value="{{ $work->id }}" @disabled($readOnly || ! $evaluatorId)><span class="text-sm text-ink">{{ $work->code ? $work->code.' — ' : '' }}{{ $work->title }}</span></label>@empty<p class="p-3 text-sm text-ink-muted">Nenhum trabalho cadastrado.</p>@endforelse</div>
            </div>
        @else
            <div class="mt-5 space-y-4">
                <x-select.native wire:model.live="workId" id="assignment-work" label="Trabalho"><option value="">Selecione um trabalho</option>@foreach ($works as $work)<option value="{{ $work->id }}">{{ $work->code ? $work->code.' — ' : '' }}{{ $work->title }}</option>@endforeach</x-select.native>
                <div class="max-h-96 space-y-1 overflow-y-auto rounded-lg border border-line p-2">@forelse ($evaluators as $evaluator)<label wire:key="assignment-evaluator-{{ $evaluator->id }}" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-3 hover:bg-canvas"><input type="checkbox" wire:model="selectedEvaluatorIds" value="{{ $evaluator->id }}" @disabled($readOnly || ! $workId || (! $evaluator->is_active && ! in_array((string) $evaluator->id, $selectedEvaluatorIds, true)))><span class="text-sm text-ink">{{ $evaluator->name }}{{ $evaluator->is_active ? '' : ' (inativo — vínculo existente)' }}</span></label>@empty<p class="p-3 text-sm text-ink-muted">Nenhum avaliador vinculado a este simpósio. <a href="{{ route('admin.symposia.evaluators.index', $symposium) }}" class="font-medium text-brand-700 underline-offset-4 hover:underline">Vincular na aba Avaliadores</a>.</p>@endforelse</div>
            </div>
        @endif
        @if (! $readOnly)<div class="mt-5 flex justify-end border-t border-line pt-5"><x-button wire:click="save" wire:loading.attr="disabled" wire:target="save">Salvar distribuição</x-button></div>@endif
    </div>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="overflow-hidden rounded-xl border border-card-line bg-card"><h3 class="border-b border-line px-5 py-4 font-display text-lg font-semibold text-ink">Trabalhos por avaliador</h3><ul class="divide-y divide-line">@forelse ($summaryEvaluators as $row)<li class="flex items-center justify-between gap-3 px-5 py-3"><span class="text-sm {{ $row['user']->is_active ? 'text-ink' : 'text-ink-muted' }}">{{ $row['user']->name }}{{ $row['user']->is_active ? '' : ' (inativo)' }}</span><x-badge variant="neutral">{{ $row['count'] }} trabalhos</x-badge></li>@empty<li class="px-5 py-4 text-sm text-ink-muted">Nenhum avaliador vinculado a este simpósio. <a href="{{ route('admin.symposia.evaluators.index', $symposium) }}" class="font-medium text-brand-700 underline-offset-4 hover:underline">Vincular na aba Avaliadores</a>.</li>@endforelse</ul></section>
        <section class="overflow-hidden rounded-xl border border-card-line bg-card"><h3 class="border-b border-line px-5 py-4 font-display text-lg font-semibold text-ink">Avaliadores por trabalho</h3><ul class="divide-y divide-line">@forelse ($works as $work)<li class="flex items-center justify-between gap-3 px-5 py-3"><span class="text-sm text-ink">{{ $work->code ? $work->code.' — ' : '' }}{{ $work->title }}</span><x-badge :variant="$work->evaluators_count === 0 ? 'danger' : 'neutral'">{{ $work->evaluators_count }} avaliadores</x-badge></li>@empty<li class="px-5 py-4 text-sm text-ink-muted">Nenhum trabalho cadastrado.</li>@endforelse</ul></section>
    </div>
</div>
