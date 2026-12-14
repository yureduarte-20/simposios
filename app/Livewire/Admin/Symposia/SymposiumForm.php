<?php

namespace App\Livewire\Admin\Symposia;

use App\Models\Symposium;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class SymposiumForm extends Component
{
    public ?Symposium $symposium = null;

    public string $name = '';

    public string $edition = '';

    public string $start_date = '';

    public string $end_date = '';

    public string $description = '';

    public bool $readOnly = false;
    public bool $has_restrictions = false;
    public ?int $max_evaluations_per_work = null;

    public function mount(?Symposium $symposium = null): void
    {
        if ($symposium !== null && $symposium->exists) {
            $this->symposium = $symposium;
            $this->name = $symposium->name;
            $this->edition = $symposium->edition;
            $this->start_date = $symposium->start_date->toDateString();
            $this->end_date = $symposium->end_date->toDateString();
            $this->description = $symposium->description ?? '';
            $this->readOnly = $symposium->status->isReadOnly();
            $this->has_restrictions = is_null($symposium->max_evaluations_per_work) ? false : true;
            $this->max_evaluations_per_work = $symposium->max_evaluations_per_work;
        }
    }

    public function save(): RedirectResponse|Redirector|null
    {
        if ($this->symposium?->exists && $this->symposium->status->isReadOnly()) {
            $this->addError('form', 'Simpósios encerrados não podem ser editados.');

            return null;
        }

        $validated = $this->validate(
            rules: [
                'name' => ['required', 'string', 'max:255'],
                'edition' => ['required', 'string', 'max:50'],
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'description' => ['nullable', 'string'],
                'has_restrictions' => ['required', 'boolean'],
                'max_evaluations_per_work' => [
                    'required_if:has_restrictions,true',
                    'prohibited_if:has_restrictions,false',
                    'nullable',
                    'integer',
                    'min:1',
                ],
            ],
            messages: [
                'name.required' => 'Informe o nome do simpósio.',
                'name.max' => 'O nome do simpósio deve ter no máximo 255 caracteres.',
                'edition.required' => 'Informe a edição ou ano do simpósio.',
                'edition.max' => 'A edição deve ter no máximo 50 caracteres.',
                'start_date.required' => 'Informe a data de início.',
                'start_date.date' => 'Informe uma data de início válida.',
                'end_date.required' => 'Informe a data de término.',
                'end_date.date' => 'Informe uma data de término válida.',
                'end_date.after_or_equal' => 'A data de término deve ser igual ou posterior à data de início.',
                'max_evaluations_per_work.prohibited_if' => 'Não é permitido definir uma quantidade de avaliações por trabalho enquanto a opção "Há restrições de avaliações" estiver desabilitada.',
                'max_evaluations_per_work.required_if' => 'Informe a quantidade de avaliações por trabalho.',
                'max_evaluations_per_work.min' => 'A quantidade de avaliações por trabalho deve ser maior ou igual a 1.',
            ],
        );

        $trimmedDescription = trim((string) ($validated['description'] ?? ''));

        $payload = [
            'name' => trim($validated['name']),
            'edition' => trim($validated['edition']),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'description' => $trimmedDescription === '' ? null : $trimmedDescription,
            'max_evaluations_per_work' => $validated['max_evaluations_per_work'],
        ];

        if ($this->symposium?->exists) {
            $this->symposium->update($payload);
            $target = $this->symposium;
        } else {
            $target = Symposium::create($payload);
        }

        session()->flash('success', 'Simpósio salvo.');

        return redirect()->route('admin.symposia.show', $target);
    }

    public function render(): View
    {
        return view('livewire.admin.symposia.symposium-form');
    }
}
