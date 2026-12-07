<?php

namespace App\Livewire\Admin\Evaluators;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class EvaluatorTable extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function toggleActive(int $evaluatorId): void
    {
        $evaluator = User::query()->evaluators()->findOrFail($evaluatorId);
        $evaluator->forceFill(['is_active' => ! $evaluator->is_active])->save();
        $this->dispatch('component::show-toast', message: $evaluator->is_active ? 'Avaliador reativado.' : 'Avaliador desativado.', type: 'success');
    }

    public function render(): View
    {
        $term = Str::lower(trim($this->search));
        $evaluators = User::query()->evaluators()->withCount('assignments')
            ->when($this->status !== '', fn (Builder $query) => $query->where('is_active', $this->status === 'active'))
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.$term.'%';
                $query->where(fn (Builder $sub) => $sub->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(email) LIKE ?', [$like]));
            })
            ->orderBy('name')->paginate(10);

        return view('livewire.admin.evaluators.evaluator-table', ['evaluators' => $evaluators]);
    }
}
