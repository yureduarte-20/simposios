<div class="rounded-xl border border-card-line bg-card p-5 shadow-xs sm:p-6">
    <form wire:submit="save" class="space-y-5" novalidate>
        <x-input wire:model="name" id="evaluator-name" label="Nome" required />
        <x-input wire:model="email" id="evaluator-email" type="email" label="E-mail" required />
        <x-input wire:model="password" id="evaluator-password" type="password" label="Senha {{ $evaluator ? '(opcional)' : '' }}" :required="! $evaluator" />
        <x-input wire:model="password_confirmation" id="evaluator-password-confirmation" type="password" label="Confirme a senha" />
        <div class="flex justify-end gap-3 border-t border-line pt-5"><a href="{{ route('admin.evaluators.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 py-2">Cancelar</a><x-button type="submit">Salvar avaliador</x-button></div>
    </form>
</div>
