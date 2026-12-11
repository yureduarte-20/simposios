<?php

namespace App\Livewire\Admin\Works;

use App\Actions\Assignments\SyncAssignments;
use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class WorkEvaluatorsManager extends Component
{
    public Symposium $symposium;

    public Work $work;

    public string $selectedEvaluatorId = '';

    public function addEvaluator(SyncAssignments $sync, ?int $evaluatorId = null): RedirectResponse|Redirector|null
    {
        $this->resetErrorBag();
        abort_unless($this->work->symposium_id === $this->symposium->id, 404);

        $targetId = $evaluatorId ?? ($this->selectedEvaluatorId !== '' ? (int) $this->selectedEvaluatorId : null);
        if ($targetId === null || $targetId <= 0) {
            $this->addError('selectedEvaluatorId', 'Selecione um avaliador para atribuir ao trabalho.');

            return null;
        }

        $currentIds = $this->work->evaluators()
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $nextIds = array_values(array_unique([...$currentIds, $targetId]));

        try {
            $sync->forWork($this->work, $nextIds);
        } catch (ValidationException $exception) {
            $this->addError('form', $this->firstValidationError($exception, 'Não foi possível atribuir o avaliador ao trabalho.'));

            return null;
        }

        return redirect()
            ->route('admin.symposia.works.show', [$this->symposium, $this->work])
            ->with('success', 'Avaliador atribuído ao trabalho.');
    }

    public function removeEvaluator(int $evaluatorId, SyncAssignments $sync): RedirectResponse|Redirector|null
    {
        $this->resetErrorBag();
        abort_unless($this->work->symposium_id === $this->symposium->id, 404);

        $currentIds = $this->work->evaluators()
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $remainingIds = array_values(array_filter(
            $currentIds,
            fn (int $id): bool => $id !== $evaluatorId,
        ));

        try {
            $sync->forWork($this->work, $remainingIds);
        } catch (ValidationException $exception) {
            $this->addError('form', $this->firstValidationError($exception, 'Não foi possível remover o avaliador do trabalho.'));

            return null;
        }

        return redirect()
            ->route('admin.symposia.works.show', [$this->symposium, $this->work])
            ->with('success', 'Avaliador removido do trabalho.');
    }

    public function render(): View
    {
        $assignments = $this->work->assignments()
            ->with(['evaluator', 'evaluation'])
            ->get()
            ->sortBy(fn (Assignment $assignment): string => Str::lower($assignment->evaluator->name))
            ->values();

        $assignedIds = $assignments->pluck('evaluator_id')->all();

        $availableEvaluators = $this->symposium->evaluators()
            ->evaluators()
            ->active()
            ->whereNotIn('users.id', $assignedIds)
            ->get();

        return view('livewire.admin.works.work-evaluators-manager', [
            'assignments' => $assignments,
            'availableEvaluators' => $availableEvaluators,
            'readOnly' => $this->symposium->fresh()->status->isReadOnly(),
        ]);
    }

    private function firstValidationError(ValidationException $exception, string $fallback): string
    {
        foreach ($exception->errors() as $messages) {
            if ($messages !== []) {
                return $messages[0];
            }
        }

        return $fallback;
    }
}
