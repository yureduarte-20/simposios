<?php

namespace App\Livewire\Admin\Works;

use App\Actions\Works\SaveWork;
use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class WorkForm extends Component
{
    public Symposium $symposium;

    public ?Work $work = null;

    public string $code = '';

    public string $title = '';

    public string $thematic_area = '';

    public array $presenters = [];

    public function mount(Symposium $symposium, ?Work $work = null): void
    {
        $this->symposium = $symposium;
        if ($work?->exists) {
            $this->work = $work->load('presenters');
            $this->code = $work->code ?? '';
            $this->title = $work->title;
            $this->thematic_area = $work->thematic_area ?? '';
            $this->presenters = $work->presenters->map(fn ($presenter): array => [
                'name' => $presenter->name,
                'email' => $presenter->email ?? '',
                'institution' => $presenter->institution ?? '',
                'is_main' => $presenter->is_main,
            ])->all();
        } else {
            $this->presenters = [['name' => '', 'email' => '', 'institution' => '', 'is_main' => true]];
        }
    }

    public function addPresenter(): void
    {
        $this->presenters[] = ['name' => '', 'email' => '', 'institution' => '', 'is_main' => false];
    }

    public function setMainPresenter(int $index): void
    {
        if (! isset($this->presenters[$index]) || $this->symposium->fresh()->status->isReadOnly()) {
            return;
        }

        foreach ($this->presenters as $key => $presenter) {
            $this->presenters[$key]['is_main'] = $key === $index;
        }
    }

    public function removePresenter(int $index): void
    {
        if (count($this->presenters) <= 1 || ! array_key_exists($index, $this->presenters)) {
            return;
        }

        unset($this->presenters[$index]);
        $this->presenters = array_values($this->presenters);
        if (count(array_filter($this->presenters, fn (array $item): bool => (bool) $item['is_main'])) === 0) {
            $this->presenters[0]['is_main'] = true;
        }
    }

    public function save(SaveWork $saveWork): RedirectResponse|Redirector|null
    {
        if ($this->symposium->fresh()->status->isReadOnly()) {
            $this->addError('form', 'Simpósios encerrados não permitem alterações nos trabalhos.');

            return null;
        }

        $validated = $this->validate([
            'code' => [
                'nullable', 'string', 'max:30',
                Rule::unique('works', 'code')->where('symposium_id', $this->symposium->id)->ignore($this->work?->id),
            ],
            'title' => ['required', 'string', 'max:500'],
            'thematic_area' => ['nullable', 'string', 'max:150'],
            'presenters' => ['required', 'array', 'min:1'],
            'presenters.*.name' => ['required', 'string', 'max:255'],
            'presenters.*.email' => ['nullable', 'email', 'max:255'],
            'presenters.*.institution' => ['nullable', 'string', 'max:255'],
            'presenters.*.is_main' => ['required', 'boolean'],
        ], [
            'code.unique' => 'Este código já está cadastrado neste simpósio.',
            'title.required' => 'Informe o título do trabalho.',
            'presenters.min' => 'Cadastre ao menos um apresentador.',
            'presenters.*.name.required' => 'Informe o nome de cada apresentador.',
            'presenters.*.email.email' => 'Informe um e-mail válido para o apresentador.',
        ]);

        if (count(array_filter($validated['presenters'], fn (array $item): bool => (bool) $item['is_main'])) !== 1) {
            $this->addError('presenters', 'Selecione exatamente um apresentador principal.');

            return null;
        }

        $work = $saveWork->handle($this->symposium, $validated, $validated['presenters'], $this->work);

        return redirect()->route('admin.symposia.works.index', $this->symposium)
            ->with('success', 'Trabalho salvo.');
    }

    public function render(): View
    {
        return view('livewire.admin.works.work-form', [
            'readOnly' => $this->symposium->fresh()->status->isReadOnly(),
        ]);
    }
}
