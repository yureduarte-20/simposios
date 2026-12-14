<div x-data="{
 has_restrictions: @entangle('has_restrictions'),
}" class="rounded-xl border border-card-line bg-card p-6 shadow-xs sm:p-8">
    @if ($readOnly)
        <div class="mb-6">
            <x-alert type="warning" title="Simpósio encerrado" :dismissible="false">
                Este simpósio está encerrado e não pode ter seus dados alterados.
            </x-alert>
        </div>
    @endif

    @error('form')
        <div class="mb-6">
            <x-alert type="danger" title="Ação não permitida" :dismissible="false">
                {{ $message }}
            </x-alert>
        </div>
    @enderror

    <form wire:submit="save" class="space-y-6" novalidate>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-12">
            <div class="sm:col-span-8">
                <x-input wire:model="name" id="symposium-name" name="name" label="Nome do simpósio"
                    placeholder="Ex.: Simpósio Acadêmico de Ciência e Tecnologia" required :disabled="$readOnly" />
            </div>

            <div class="sm:col-span-4">
                <x-input wire:model="edition" id="symposium-edition" name="edition" label="Edição / Ano"
                    placeholder="Ex.: 2026 ou XII Edição" required :disabled="$readOnly" />
            </div>

            <div class="sm:col-span-6">
                <x-input wire:model="start_date" id="symposium-start-date" name="start_date" type="date"
                    label="Data de início" required :disabled="$readOnly" />
            </div>

            <div class="sm:col-span-6">
                <x-input wire:model="end_date" id="symposium-end-date" name="end_date" type="date"
                    label="Data de término" required :disabled="$readOnly" />
            </div>

            <div class="sm:col-span-12">
                <label for="symposium-description" class="mb-2 block text-sm font-medium text-ink">
                    Descrição
                </label>
                <textarea wire:model="description" id="symposium-description" name="description" rows="4"
                    placeholder="Informações gerais ou orientações sobre o simpósio (opcional)" @disabled($readOnly)
                    @class([
                        'block w-full rounded-lg border px-4 py-3 text-base text-ink placeholder:text-ink-muted/60 focus:outline-none disabled:pointer-events-none disabled:opacity-60',
                        'border-danger focus:border-danger focus:ring-danger' => $errors->has('description'),
                        'border-line focus:border-primary focus:ring-primary' => !$errors->has('description'),
                        'bg-canvas text-ink-muted' => $readOnly,
                        'bg-surface' => !$readOnly,
                    ])></textarea>
                @error('description')
                    <p class="mt-2 text-sm font-medium text-danger" role="alert">
                        {{ $message }}
                    </p>
                @enderror
            </div>
            <div class="sm:col-span-12">
                <div class="flex items-center mb-2">
                    <input wire:model="has_restrictions" type="checkbox"
                        class="shrink-0 size-4 bg-transparent border-line-3 rounded-sm shadow-2xs text-primary focus:ring-0 focus:ring-offset-0 checked:bg-primary-checked checked:border-primary-checked disabled:opacity-50 disabled:pointer-events-none"
                        id="hs-default-checkbox">
                    <label for="hs-default-checkbox" class="text-sm ms-3 text-muted-foreground-1">Há restrições de
                        avaliações</label>
                </div>
                @error('has_restrictions')
                    <p class="mt-2 text-sm font-medium text-danger" role="alert">
                        {{ $message }}
                    </p>
                @enderror
                @error('max_evaluations_per_work')
                    <p class="mt-2 text-sm font-medium text-danger" role="alert">
                        {{ $message }}
                    </p>
                @enderror
                <div x-show="has_restrictions">
                    <x-input wire:model="max_evaluations_per_work" label="Quantidade de avaliações por trabalho"
                        type="number" min="1" />
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-line pt-5">
            <a href="{{ $symposium?->exists ? route('admin.symposia.show', $symposium) : route('admin.symposia.index') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas">
                {{ $readOnly ? 'Voltar' : 'Cancelar' }}
            </a>

            @if (!$readOnly)
                <x-button type="submit" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Salvar simpósio</span>
                    <span wire:loading.inline wire:target="save">Salvando...</span>
                </x-button>
            @endif
        </div>
    </form>
</div>