<?php

namespace App\Livewire\Evaluator;

use App\Enums\SymposiumStatus;
use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;

class MyWorks extends Component
{
    public string $search = '';

    public string $tab = 'assigned';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['assigned', 'unassigned'], true)) {
            $this->tab = $tab;
        }
    }

    public function render(): View
    {
        $user = auth()->user();
        $term = Str::lower(trim($this->search));

        /** @var Collection<int, Symposium> $linkedSymposia */
        $linkedSymposia = $user->symposiums()
            ->withStatus(SymposiumStatus::Active)
            ->orderBy('name')
            ->orderBy('edition')
            ->get();

        if ($linkedSymposia->isEmpty()) {
            return view('livewire.evaluator.my-works', [
                'hasLinkedSymposia' => false,
                'assignedGroups' => collect(),
                'unassignedGroups' => collect(),
                'totalWorks' => 0,
                'completedWorks' => 0,
                'unassignedCount' => 0,
                'hasSearch' => $term !== '',
            ]);
        }

        $works = Work::query()
            ->whereIn('symposium_id', $linkedSymposia->modelKeys())
            ->when($term !== '', function (Builder $query) use ($term): void {
                $like = '%'.$term.'%';
                $query->where(fn (Builder $work) => $work
                    ->whereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$like]));
            })
            ->with(['symposium', 'presenters', 'mainPresenter'])
            ->withCount([
                'assignments as completed_evaluations_count' => fn (Builder $query) => $query->whereHas('evaluation'),
            ])
            ->get()
            ->sortBy(fn (Work $work): array => [
                $work->schedule === null ? 1 : 0,
                $work->schedule?->timestamp ?? 0,
                $work->code ?? $work->title,
                $work->title,
            ]);

        $assignmentsByWorkId = $works->isEmpty()
            ? collect()
            : Assignment::query()
                ->forEvaluator($user)
                ->whereIn('work_id', $works->modelKeys())
                ->with('evaluation')
                ->get()
                ->keyBy('work_id');

        $assignedWorks = collect();
        $unassignedWorks = collect();

        foreach ($works as $work) {
            if ($assignmentsByWorkId->has($work->id)) {
                $assignedWorks->push([
                    'work' => $work,
                    'assignment' => $assignmentsByWorkId->get($work->id),
                ]);
            } else {
                $unassignedWorks->push([
                    'work' => $work,
                    'assignment' => null,
                ]);
            }
        }

        $activeAssigned = $assignedWorks->reject(fn (array $item): bool => $item['work']->isAbsent());
        $totalWorks = $activeAssigned->count();
        $completedWorks = $activeAssigned->filter(fn (array $item): bool => $item['assignment']->evaluation !== null)->count();

        return view('livewire.evaluator.my-works', [
            'hasLinkedSymposia' => true,
            'assignedGroups' => $this->groupBySymposium($assignedWorks),
            'unassignedGroups' => $this->groupBySymposium($unassignedWorks),
            'totalWorks' => $totalWorks,
            'completedWorks' => $completedWorks,
            'unassignedCount' => $unassignedWorks->count(),
            'hasSearch' => $term !== '',
        ]);
    }

    /**
     * @param  Collection<int, array{work: Work, assignment: ?Assignment}>  $items
     * @return Collection<int, array{symposium: Symposium, items: Collection<int, array{work: Work, assignment: ?Assignment}>}>
     */
    private function groupBySymposium(Collection $items): Collection
    {
        return $items
            ->groupBy(fn (array $item): int => $item['work']->symposium_id)
            ->map(fn (Collection $group): array => [
                'symposium' => $group->first()['work']->symposium,
                'items' => $group->values(),
            ])
            ->sortBy(fn (array $group): string => $group['symposium']->name.' '.$group['symposium']->edition)
            ->values();
    }
}
