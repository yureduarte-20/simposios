<div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
    <form wire:submit="save" class="space-y-5" novalidate>
        <x-input wire:model="name" id="evaluator-name" label="Nome" required />
        <x-input wire:model="email" id="evaluator-email" type="email" label="E-mail" required />
        <div>
            <div class="mb-2 flex min-h-11 items-center justify-between gap-4">
                <label for="evaluator-password" class="block text-sm font-medium text-ink">
                    Senha {{ $evaluator ? '(opcional)' : '' }}
                    @if (! $evaluator)
                        <span class="text-danger" aria-hidden="true">*</span>
                    @endif
                </label>
                <button
                    type="button"
                    wire:click="generatePassword"
                    class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700 underline-offset-4 hover:underline focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                    Gerar senha aleatória
                </button>
            </div>
            <x-input wire:model="password" id="evaluator-password" name="password" :type="$showPassword ? 'text' : 'password'" :required="! $evaluator" />
        </div>
        <x-input wire:model="password_confirmation" id="evaluator-password-confirmation" name="password_confirmation" :type="$showPassword ? 'text' : 'password'" label="Confirme a senha" />
        <div class="flex justify-end gap-3 border-t border-line pt-5"><a href="{{ route('admin.evaluators.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 py-2">Cancelar</a><x-button type="submit">Salvar avaliador</x-button></div>
    </form>
</div>
