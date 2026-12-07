<div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
    @error('form')<x-alert type="danger" title="Ação não permitida" :dismissible="false">{{ $message }}</x-alert>@enderror
    <form wire:submit="save" class="space-y-6" novalidate>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-input wire:model="title" id="work-title" name="title" label="Título do trabalho" required :disabled="$readOnly" />
            <x-input wire:model="code" id="work-code" name="code" label="Código (opcional)" :disabled="$readOnly" />
            <x-input wire:model="thematic_area" id="work-area" name="thematic_area" label="Área temática" :disabled="$readOnly" />
        </div>
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-display text-lg font-semibold text-ink">Apresentadores</h3>
                @if (! $readOnly)<x-button type="button" color="secondary" wire:click="addPresenter">Adicionar apresentador</x-button>@endif
            </div>
            @error('presenters')<p class="text-sm font-medium text-danger" role="alert">{{ $message }}</p>@enderror
            @foreach ($presenters as $index => $presenter)
                <div wire:key="presenter-{{ $index }}" class="grid grid-cols-1 gap-3 rounded-lg border border-line p-4 sm:grid-cols-2">
                    <x-input wire:model="presenters.{{ $index }}.name" id="presenter-name-{{ $index }}" label="Nome" required :disabled="$readOnly" />
                    <x-input wire:model="presenters.{{ $index }}.email" id="presenter-email-{{ $index }}" label="E-mail" :disabled="$readOnly" />
                    <x-input wire:model="presenters.{{ $index }}.institution" id="presenter-institution-{{ $index }}" label="Instituição" :disabled="$readOnly" />
                    <div class="flex items-center justify-between gap-3">
                        <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-ink">
                            <input type="radio" name="main-presenter" value="{{ $index }}" @checked($presenter['is_main']) wire:click="setMainPresenter({{ $index }})" @disabled($readOnly)>
                            Principal
                        </label>
                        @if (! $readOnly && count($presenters) > 1)<button type="button" wire:click="removePresenter({{ $index }})" class="text-sm font-medium text-danger">Remover</button>@endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="flex justify-end gap-3 border-t border-line pt-5">
            <a href="{{ route('admin.symposia.works.index', $symposium) }}" class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 py-2 text-sm">Voltar</a>
            @if (! $readOnly)<x-button type="submit">Salvar trabalho</x-button>@endif
        </div>
    </form>
</div>
