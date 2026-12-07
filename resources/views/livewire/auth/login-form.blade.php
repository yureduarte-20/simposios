<div>
    @if (session()->has('url.intended'))
        <div
            class="mb-5 flex items-start gap-3 rounded-lg border border-brand-200 bg-brand-50 p-3.5 text-sm text-brand-800"
            role="status"
        >
            <svg class="mt-0.5 size-5 shrink-0 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                <path d="M14 14h3v3h-3zM18 18h3v3h-3zM18 14h3" />
            </svg>
            <p class="leading-snug">
                Após autenticar, você será direcionado automaticamente para a página solicitada.
            </p>
        </div>
    @endif

    <form wire:submit="authenticate" class="space-y-5" novalidate>
        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-ink">
                E-mail
            </label>
            <input
                id="email"
                type="email"
                wire:model="email"
                name="email"
                inputmode="email"
                autocomplete="email"
                autofocus
                required
                placeholder="nome@instituicao.edu.br"
                @class([
                    'block w-full rounded-lg border bg-surface px-4 py-3 text-base text-ink placeholder:text-ink-muted/60 focus:outline-none disabled:pointer-events-none disabled:opacity-50',
                    'border-danger focus:border-danger focus:ring-danger' => $errors->has('email'),
                    'border-line focus:border-primary focus:ring-primary' => ! $errors->has('email'),
                ])
            >
            @error('email')
                <p class="mt-2 text-sm font-medium text-danger" role="alert">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div x-data="{ showPassword: false }">
            <label for="password" class="mb-2 block text-sm font-medium text-ink">
                Senha
            </label>
            <div class="relative">
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    wire:model="password"
                    name="password"
                    autocomplete="current-password"
                    required
                    placeholder="Digite sua senha"
                    @class([
                        'block w-full rounded-lg border bg-surface py-3 pr-12 pl-4 text-base text-ink placeholder:text-ink-muted/60 focus:outline-none disabled:pointer-events-none disabled:opacity-50',
                        'border-danger focus:border-danger focus:ring-danger' => $errors->has('password'),
                        'border-line focus:border-primary focus:ring-primary' => ! $errors->has('password'),
                    ])
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 end-0 flex items-center px-3.5 text-ink-muted hover:text-ink focus:outline-none"
                    :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'"
                >
                    <svg x-show="!showPassword" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                        <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                        <line x1="2" x2="22" y1="2" y2="22" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-2 text-sm font-medium text-danger" role="alert">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <div class="flex items-center">
            <input
                id="remember"
                type="checkbox"
                wire:model="remember"
                name="remember"
                class="size-4 shrink-0 rounded-sm border-line text-primary focus:ring-primary"
            >
            <label for="remember" class="ms-2.5 text-sm text-ink select-none">
                Lembrar de mim neste dispositivo
            </label>
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="authenticate"
            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-3 text-base font-semibold text-primary-foreground transition-colors hover:bg-primary-hover focus:bg-primary-focus focus:outline-none disabled:pointer-events-none disabled:opacity-60"
        >
            <span wire:loading.remove wire:target="authenticate">Entrar no sistema</span>
            <span wire:loading.inline-flex wire:target="authenticate" class="inline-flex items-center gap-2">
                <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                </svg>
                Autenticando...
            </span>
        </button>
    </form>
</div>
