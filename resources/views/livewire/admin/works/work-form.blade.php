<div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6" x-data="{
    openAreaDialog() {
        const dialog = this.$refs.areaDialog;
        dialog.showModal();
        this.$nextTick(() => this.$refs.areaName.focus());
    },
    closeAreaDialog() {
        this.$refs.areaDialog.close();
        this.$refs.createAreaLink.focus();
    }
}" x-on:thematic-area-modal-closed.window="closeAreaDialog()" x-on:thematic-area-modal-focus.window="$nextTick(() => $refs.areaName.focus())">
    @error('form')<x-alert type="danger" title="Ação não permitida" :dismissible="false">{{ $message }}</x-alert>@enderror
    <form wire:submit="save" class="space-y-6" novalidate>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-input wire:model="title" id="work-title" name="title" label="Título do trabalho" required :disabled="$readOnly" />
            <x-input wire:model="code" id="work-code" name="code" label="Código (opcional)" :disabled="$readOnly" />
            <x-input wire:model="location" id="work-location" name="location" label="Local (opcional)" placeholder="Ex.: Auditório Central, Sala B-12" maxlength="150" :disabled="$readOnly" />
            <x-input wire:model="schedule" id="work-schedule" name="schedule" type="datetime-local" label="Data e horário (opcional)" :disabled="$readOnly" />
            <div class="sm:col-span-2">
                <x-input
                    wire:model="type_presentation"
                    id="work-type-presentation"
                    name="type_presentation"
                    list="work-presentation-types"
                    label="Modalidade de Apresentação (opcional)"
                    placeholder="Ex.: Comunicação Oral, Banner / Pôster"
                    maxlength="255"
                    :disabled="$readOnly"
                />
                <datalist id="work-presentation-types">
                    @foreach ($presentationTypes as $presentationType)
                        <option value="{{ $presentationType }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="sm:col-span-2">
                <div class="mb-2 flex min-h-11 items-center justify-between gap-4">
                    <label for="work-area" class="block text-sm font-medium text-ink">Área temática</label>
                    @if (! $readOnly)
                        <button x-ref="createAreaLink" type="button" x-on:click="openAreaDialog()" class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700 underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Criar área temática</button>
                    @endif
                </div>
                <div wire:key="work-area-options-{{ $thematicAreas->count() }}">
                    <x-select wire:model="thematic_area_id" id="work-area" name="thematic_area_id" placeholder="Sem área temática" :disabled="$readOnly">
                        <option value="">Sem área temática</option>
                        @foreach ($thematicAreas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>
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

    @if (! $readOnly)
        <dialog x-ref="areaDialog" x-on:cancel.prevent="closeAreaDialog()" x-on:click.self="closeAreaDialog()" aria-labelledby="thematic-area-dialog-title" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-line bg-surface p-0 text-ink shadow-xl backdrop:bg-ink/40">
            <form wire:submit="createThematicArea" class="space-y-5 p-6" novalidate>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="thematic-area-dialog-title" class="font-display text-xl font-semibold">Nova área temática</h2>
                        <p class="mt-1 text-sm text-ink-muted">A área ficará disponível para trabalhos deste simpósio.</p>
                    </div>
                    <button type="button" x-on:click="closeAreaDialog()" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-ink-muted hover:bg-canvas focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" aria-label="Fechar modal">×</button>
                </div>
                <x-input wire:model="thematicAreaName" id="thematic-area-name" name="thematicAreaName" label="Nome da área temática" required maxlength="150" x-ref="areaName" />
                <div class="flex justify-end gap-3 border-t border-line pt-4">
                    <button type="button" x-on:click="closeAreaDialog()" class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 py-2 text-sm font-medium text-ink">Cancelar</button>
                    <x-button type="submit">Criar área</x-button>
                </div>
            </form>
        </dialog>
    @endif
</div>
