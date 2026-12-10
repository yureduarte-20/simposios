<?php

namespace App\Livewire\Admin\Symposia;

use App\Actions\Symposia\ManageSymposiumEvaluators;
use App\Models\Symposium;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class SymposiumEvaluatorsManager extends Component
{
    public Symposium $symposium;

    public string $searchAvailable = '';

    public function addEvaluator(int $userId, ManageSymposiumEvaluators $manage): void
    {
        $this->resetErrorBag();
        $evaluator = User::query()->evaluators()->findOrFail($userId);

        try {
            $manage->attach($this->symposium, $evaluator);
            $this->dispatch('component::show-toast', message: 'Avaliador vinculado ao simpósio.', type: 'success');
        } catch (ValidationException $exception) {
            $this->addError('form', $exception->errors()['form'][0] ?? 'Não foi possível vincular o avaliador.');
        }
    }

    public function removeEvaluator(int $userId, ManageSymposiumEvaluators $manage): void
    {
        $this->resetErrorBag();
        $evaluator = User::query()->evaluators()->findOrFail($userId);

        try {
            $manage->detach($this->symposium, $evaluator);
            $this->dispatch('component::show-toast', message: 'Avaliador removido do simpósio.', type: 'success');
        } catch (ValidationException $exception) {
            $this->addError('form', $exception->errors()['form'][0] ?? 'Não foi possível remover o avaliador.');
        }
    }

    public function render(): View
    {
        $symposiumId = $this->symposium->id;
        $term = Str::lower(trim($this->searchAvailable));

        $linkedEvaluators = $this->symposium->evaluators()
            ->withCount([
                'assignments as symposium_assignments_count' => fn (Builder $query) => $query
                    ->whereHas('work', fn (Builder $work) => $work->where('symposium_id', $symposiumId)),
                'assignments as symposium_completed_count' => fn (Builder $query) => $query
                    ->whereHas('work', fn (Builder $work) => $work->where('symposium_id', $symposiumId))
                    ->whereHas('evaluation'),
            ])
            ->get();

        $linkedIds = $linkedEvaluators->pluck('id')->all();

        $availableEvaluators = User::query()
            ->evaluators()
            ->active()
            ->whereNotIn('id', $linkedIds)
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.$term.'%';
                $query->where(fn (Builder $sub) => $sub
                    ->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]));
            })
            ->orderBy('name')
            ->get();

        return view('livewire.admin.symposia.symposium-evaluators-manager', [
            'linkedEvaluators' => $linkedEvaluators,
            'availableEvaluators' => $availableEvaluators,
            'readOnly' => $this->symposium->fresh()->status->isReadOnly(),
        ]);
    }
}
