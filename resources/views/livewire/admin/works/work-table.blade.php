<div class="space-y-4">
    @error('form')<x-alert type="danger" title="Ação não permitida" :dismissible="false">{{ $message }}</x-alert>@enderror
    <div class="grid grid-cols-1 gap-4 rounded-xl border border-card-line bg-card p-4 sm:grid-cols-2">
        <x-input wire:model.live.debounce.300ms="search" id="works-search" type="search" label="Buscar trabalho" placeholder="Título, código ou apresentador" />
        <x-select.native wire:model.live="area" id="works-area" label="Área temática"><option value="">Todas as áreas</option>@foreach ($areas as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</x-select.native>
    </div>
    @if ($works->isEmpty())
        <x-empty-state title="Nenhum trabalho encontrado" description="Cadastre trabalhos ou ajuste os filtros." />
    @else
        <div class="overflow-hidden rounded-xl border border-card-line bg-card shadow-xs"><div class="overflow-x-auto"><table class="min-w-full divide-y divide-line text-left text-sm">
            <thead class="bg-canvas text-ink-muted"><tr><th class="px-5 py-3">Código</th><th class="px-5 py-3">Trabalho</th><th class="px-5 py-3">Apresentador principal</th><th class="px-5 py-3">Avaliadores</th><th class="px-5 py-3 text-right">Ações</th></tr></thead>
            <tbody class="divide-y divide-line">@foreach ($works as $work)<tr wire:key="work-{{ $work->id }}"><td class="px-5 py-4">{{ $work->code ?: '—' }}</td><td class="px-5 py-4"><a href="{{ route('admin.symposia.works.show', [$symposium, $work]) }}" class="font-medium text-ink hover:text-brand-700 hover:underline">{{ $work->title }}</a>@if ($work->thematicArea || $work->location || $work->schedule)<p class="text-xs text-ink-muted">{{ collect([$work->thematicArea?->name, $work->location, $work->schedule])->filter()->implode(' · ') }}</p>@endif</td><td class="px-5 py-4">{{ $work->mainPresenter?->name }}</td><td class="px-5 py-4 tabular-nums">{{ $work->evaluators_count }}</td><td class="px-5 py-4 text-right"><div class="inline-flex gap-2"><a href="{{ route('admin.symposia.works.show', [$symposium, $work]) }}" class="rounded-lg border border-line px-3 py-2 text-xs">Detalhes</a><a href="{{ route('admin.symposia.works.edit', [$symposium, $work]) }}" class="rounded-lg border border-line px-3 py-2 text-xs">Editar</a><a href="{{ route('admin.symposia.works.qrcode', [$symposium, $work]) }}" class="rounded-lg border border-line px-3 py-2 text-xs">QR Code</a>@if (! $readOnly)<button type="button" x-on:click="window.confirmDialog({ title: 'Remover trabalho', description: @js('Deseja remover ' . $work->title . '?'), acceptLabel: 'Remover', accept: () => $wire.delete({{ $work->id }}) })" class="rounded-lg border border-danger/30 px-3 py-2 text-xs text-danger">Remover</button>@endif</div></td></tr>@endforeach</tbody>
        </table></div>@if ($works->hasPages())<div class="border-t border-line p-4">{{ $works->links() }}</div>@endif</div>
    @endif
</div>
