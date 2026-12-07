<?php

namespace App\Livewire\Auth;

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class LoginForm extends Component
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    /**
     * Transfere erros de sessão (ex.: usuário desativado) para a error bag do componente.
     */
    public function mount(): void
    {
        $sessionErrors = session('errors');

        if ($sessionErrors instanceof ViewErrorBag && $sessionErrors->has('email')) {
            $this->addError('email', $sessionErrors->first('email'));
        }
    }

    /**
     * Valida credenciais, aplica rate limiting e autentica o usuário.
     */
    public function authenticate(): RedirectResponse|Redirector|null
    {
        $this->validate(
            rules: [
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
                'remember' => ['boolean'],
            ],
            messages: [
                'email.required' => 'Informe o seu e-mail institucional ou cadastrado.',
                'email.email' => 'Informe um endereço de e-mail válido.',
                'password.required' => 'Informe a sua senha.',
            ],
        );

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $unit = $seconds === 1 ? 'segundo' : 'segundos';

            $this->addError(
                'email',
                "Muitas tentativas de acesso. Tente novamente em {$seconds} {$unit}."
            );

            return null;
        }

        $credentials = [
            'email' => Str::lower(trim($this->email)),
            'password' => $this->password,
        ];

        if (! Auth::attempt($credentials, $this->remember)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $this->reset('password');

            $this->addError(
                'email',
                'E-mail ou senha inválidos. Verifique suas credenciais e tente novamente.'
            );

            return null;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $user = Auth::user();

        if (! $user || ! $user->is_active) {
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
            $this->reset('password');

            $this->addError('email', EnsureUserIsActive::INACTIVE_MESSAGE);

            return null;
        }

        if (! $user->hasAnyRole(['admin', 'evaluator'])) {
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();

            $this->addError(
                'email',
                'Esta conta não possui um perfil de acesso ativo. Procure a organização do simpósio.'
            );

            return null;
        }

        $defaultUrl = $user->hasRole('admin')
            ? route('admin.dashboard')
            : route('evaluator.works.index');

        return redirect()->intended($defaultUrl);
    }

    /**
     * Chave de limitação de tentativas combinando e-mail normalizado e IP.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim($this->email)).'|'.request()->ip());
    }

    /**
     * Renderiza o formulário de login.
     */
    public function render(): View
    {
        return view('livewire.auth.login-form');
    }
}
