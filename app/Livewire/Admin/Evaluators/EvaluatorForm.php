<?php

namespace App\Livewire\Admin\Evaluators;

use App\Actions\Users\CreateEvaluator;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class EvaluatorForm extends Component
{
    public ?User $evaluator = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $showPassword = false;

    public function generatePassword(): void
    {
        $generated = Str::password(8, letters: true, numbers: true, symbols: false, spaces: false);
        $this->password = $generated;
        $this->password_confirmation = $generated;
        $this->showPassword = true;
        $this->resetValidation(['password', 'password_confirmation']);
    }

    public function mount(?User $evaluator = null): void
    {
        if ($evaluator?->exists) {
            abort_unless($evaluator->hasRole('evaluator'), 404);
            $this->evaluator = $evaluator;
            $this->name = $evaluator->name;
            $this->email = $evaluator->email;
        }
    }

    public function save(CreateEvaluator $create): RedirectResponse|Redirector|null
    {
        if ($this->evaluator !== null) {
            $this->evaluator = User::query()->evaluators()->findOrFail($this->evaluator->id);
        }

        $this->email = Str::lower(trim($this->email));
        if (User::query()->whereRaw('LOWER(email) = ?', [$this->email])->whereKeyNot($this->evaluator?->id)->exists()) {
            $this->addError('email', 'Já existe um usuário cadastrado com este e-mail.');

            return null;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->evaluator?->id)],
            'password' => [$this->evaluator ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Informe o nome do avaliador.',
            'email.required' => 'Informe o e-mail do avaliador.',
            'email.unique' => 'Já existe um usuário cadastrado com este e-mail.',
            'password.required' => 'Informe a senha inicial.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'password.confirmed' => 'As senhas não conferem.',
        ]);

        if ($this->evaluator) {
            $this->evaluator->update([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                ...($validated['password'] ? ['password' => Hash::make($validated['password'])] : []),
            ]);
            session()->flash('success', 'Avaliador atualizado.');
        } else {
            $create->handle($validated);
            session()->flash('success', 'Avaliador cadastrado.');
        }

        return redirect()->route('admin.evaluators.index');
    }

    public function render(): View
    {
        return view('livewire.admin.evaluators.evaluator-form');
    }
}
