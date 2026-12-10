<?php

namespace App\Livewire\Admin\Assignments;

use App\Actions\Assignments\SyncAssignments;
use App\Models\Symposium;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class AssignmentManager extends Component
{
    public Symposium $symposium;

    public string $mode = 'evaluator';

    public ?int $evaluatorId = null;

    public ?int $workId = null;

    public array $selectedWorkIds = [];

    public array $selectedEvaluatorIds = [];

    public string $search = '';

    public function updatedMode(): void
    {
        $this->reset(['evaluatorId', 'workId', 'selectedWorkIds', 'selectedEvaluatorIds', 'search']);
    }

    public function updatedEvaluatorId(): void
    {
        $this->selectedWorkIds = $this->evaluatorId
            ? $this->symposium->works()->whereHas('evaluators', fn ($query) => $query->where('users.id', $this->evaluatorId))->pluck('id')->map(fn ($id) => (string) $id)->all()
            : [];
    }

    public function updatedWorkId(): void
    {
        $this->selectedEvaluatorIds = $this->workId
            ? $this->symposium->works()->findOrFail($this->workId)->evaluators()->pluck('users.id')->map(fn ($id) => (string) $id)->all()
            : [];
    }

    public function save(SyncAssignments $sync): void
    {
        if ($this->symposium->fresh()->status->isReadOnly()) {
            $this->addError('form', 'Simpósios encerrados não permitem alterar a distribuição.');

            return;
        }

        try {
            if ($this->mode === 'evaluator') {
                $validated = Validator::make(['evaluatorId' => $this->evaluatorId, 'selectedWorkIds' => $this->selectedWorkIds], [
                    'evaluatorId' => ['required', 'integer'],
                    'selectedWorkIds' => ['array'],
                    'selectedWorkIds.*' => ['integer'],
                ])->validate();
                $evaluator = User::query()->findOrFail($validated['evaluatorId']);
                $sync->forEvaluator($this->symposium, $evaluator, $validated['selectedWorkIds']);
            } else {
                $validated = Validator::make(['workId' => $this->workId, 'selectedEvaluatorIds' => $this->selectedEvaluatorIds], [
                    'workId' => ['required', 'integer'],
                    'selectedEvaluatorIds' => ['array'],
                    'selectedEvaluatorIds.*' => ['integer'],
                ])->validate();
                $work = $this->symposium->works()->findOrFail($validated['workId']);
                $sync->forWork($work, $validated['selectedEvaluatorIds']);
            }
            $this->dispatch('component::show-toast', message: 'Distribuição salva.', type: 'success');
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                $this->addError($key === 'form' ? 'form' : 'selection', $messages[0]);
            }
        }
    }

    public function render(): View
    {
        $term = Str::lower(trim($this->search));
        $works = $this->symposium->works()
            ->withCount('evaluators')
            ->when($term !== '', fn ($query) => $query->where(fn ($sub) => $sub->whereRaw('LOWER(title) LIKE ?', ['%'.$term.'%'])->orWhereRaw('LOWER(code) LIKE ?', ['%'.$term.'%'])))
            ->orderBy('code')->orderBy('title')->get();
        $activeEvaluators = $this->symposium->evaluators()->evaluators()->active()->get();
        $existingEvaluators = $this->symposium->evaluators()->evaluators()
            ->whereHas('assignments.work', fn ($query) => $query->where('symposium_id', $this->symposium->id))
            ->get();
        $evaluatorOptions = $activeEvaluators->merge($existingEvaluators)->unique('id')->sortBy('name')->values();
        $summaryEvaluators = $evaluatorOptions->map(fn (User $evaluator): array => [
            'user' => $evaluator,
            'count' => $evaluator->assignments()->whereHas('work', fn ($query) => $query->where('symposium_id', $this->symposium->id))->count(),
        ]);

        return view('livewire.admin.assignments.assignment-manager', [
            'works' => $works,
            'evaluators' => $evaluatorOptions,
            'summaryEvaluators' => $summaryEvaluators,
            'readOnly' => $this->symposium->fresh()->status->isReadOnly(),
        ]);
    }
}
