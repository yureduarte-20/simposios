<?php

namespace App\Livewire\Evaluator;

use App\Enums\SymposiumStatus;
use App\Models\Assignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;

class MyWorks extends Component
{
    public string $search = '';

    public function render(): View
    {
        $term = Str::lower(trim($this->search));
        $assignments = Assignment::query()
            ->forEvaluator(auth()->user())
            ->whereHas('work.symposium', fn (Builder $query) => $query->withStatus(SymposiumStatus::Active))
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.$term.'%';
                $query->whereHas('work', fn (Builder $work) => $work
                    ->whereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$like]));
            })
            ->with([
                'work.symposium',
                'work.presenters',
                'work.mainPresenter',
                'evaluation',
            ])
            ->get()
            ->sortBy(fn (Assignment $assignment): string => $assignment->work->code ?? $assignment->work->title)
            ->groupBy(fn (Assignment $assignment): int => $assignment->work->symposium_id);

        $symposia = $assignments->map(fn ($items) => [
            'symposium' => $items->first()->work->symposium,
            'assignments' => $items,
        ])->sortBy(fn (array $group): string => $group['symposium']->name.' '.$group['symposium']->edition)->values();

        $total = $assignments->flatten(1)->count();
        $completed = $assignments->flatten(1)->filter(fn (Assignment $assignment): bool => $assignment->evaluation !== null)->count();

        return view('livewire.evaluator.my-works', [
            'symposia' => $symposia,
            'totalWorks' => $total,
            'completedWorks' => $completed,
            'hasSearch' => $term !== '',
        ]);
    }
}
