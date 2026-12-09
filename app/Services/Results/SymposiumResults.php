<?php

namespace App\Services\Results;

use App\Data\Results\DistributionItem;
use App\Data\Results\EvaluatorProgress;
use App\Data\Results\ProgressSummary;
use App\Data\Results\WorkDistributions;
use App\Data\Results\WorkResult;
use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\Work;
use App\Support\Decimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SymposiumResults
{
    public function summary(Symposium $symposium): ProgressSummary
    {
        $totalWorks = $symposium->works()->count();
        $totalAssignments = Assignment::query()->whereHas('work', fn ($query) => $query->where('symposium_id', $symposium->id))->count();
        $completed = Assignment::query()
            ->whereHas('work', fn ($query) => $query->where('symposium_id', $symposium->id))
            ->whereHas('evaluation')
            ->count();
        $pending = $totalAssignments - $completed;
        $percent = $totalAssignments === 0 ? 0 : intdiv($completed * 100, $totalAssignments);

        return new ProgressSummary($totalWorks, $totalAssignments, $completed, $pending, $percent);
    }

    /** @return Collection<int, WorkResult> */
    public function ranking(Symposium $symposium): Collection
    {
        $works = $symposium->works()
            ->with([
                'presenters',
                'assignments.evaluator',
                'assignments.evaluation.scores.criterion',
            ])
            ->get();

        $results = $works->map(function (Work $work): array {
            $evaluations = $work->assignments
                ->filter(fn (Assignment $assignment): bool => $assignment->evaluation !== null)
                ->map(fn (Assignment $assignment): array => [
                    'evaluator' => $assignment->evaluator->name,
                    'total' => $assignment->evaluation->total_score,
                    'comments' => $assignment->evaluation->comments,
                    'scores' => $assignment->evaluation->scores
                        ->sortBy(fn ($score) => $score->criterion->display_order)
                        ->map(fn ($score): array => [
                            'criterion_id' => $score->criterion_id,
                            'criterion' => $score->criterion->name,
                            'score' => $score->score,
                        ])
                        ->values()
                        ->all(),
                ])
                ->values();
            $finalScore = Decimal::average($evaluations->pluck('total'));

            return [
                'work' => $work,
                'presenterNames' => $work->presenterNames,
                'receivedCount' => $evaluations->count(),
                'expectedCount' => $work->assignments->count(),
                'finalScore' => $finalScore,
                'evaluations' => $evaluations->all(),
            ];
        });

        $sorted = $results->sort(function (array $left, array $right): int {
            if ($left['finalScore'] === null && $right['finalScore'] !== null) {
                return 1;
            }
            if ($left['finalScore'] !== null && $right['finalScore'] === null) {
                return -1;
            }
            if ($left['finalScore'] !== null && $right['finalScore'] !== null) {
                $scoreOrder = $right['finalScore']->compareTo($left['finalScore']);
                if ($scoreOrder !== 0) {
                    return $scoreOrder;
                }
            }

            return [$left['work']->code ?? '', $left['work']->title]
                <=> [$right['work']->code ?? '', $right['work']->title];
        })->values();

        $position = 0;
        $previousScore = null;
        $ranked = [];

        foreach ($sorted as $index => $result) {
            if ($result['finalScore'] !== null) {
                if ($previousScore === null || ! $result['finalScore']->isEqualTo($previousScore)) {
                    $position = $index + 1;
                }
                $previousScore = $result['finalScore'];
            } else {
                $position = 0;
            }

            $ranked[] = new WorkResult(
                $position === 0 ? null : $position,
                $result['work'],
                $result['presenterNames'],
                $result['receivedCount'],
                $result['expectedCount'],
                $result['finalScore'],
                $result['evaluations'],
            );
        }

        return collect($ranked);
    }

    /** @return Collection<int, EvaluatorProgress> */
    public function evaluatorProgress(Symposium $symposium): Collection
    {
        $assignments = Assignment::query()
            ->whereHas('work', fn ($query) => $query->where('symposium_id', $symposium->id))
            ->with(['evaluator', 'evaluation'])
            ->get()
            ->groupBy('evaluator_id');

        return $assignments
            ->map(fn (Collection $items): EvaluatorProgress => new EvaluatorProgress(
                $items->first()->evaluator->name,
                $items->count(),
                $items->filter(fn (Assignment $assignment): bool => $assignment->evaluation !== null)->count(),
                $items->filter(fn (Assignment $assignment): bool => $assignment->evaluation === null)->count(),
            ))
            ->sortBy('name')
            ->values();
    }

    public function distributions(Symposium $symposium): WorkDistributions
    {
        $works = $symposium->works()
            ->with('thematicArea:id,name')
            ->get(['id', 'thematic_area_id', 'location']);

        $byThematicArea = $this->aggregateDistribution(
            $works->map(fn (Work $work): string => $this->normalizeDistributionLabel(
                $work->thematicArea?->name,
                'Sem área temática',
            )),
        );

        $byLocation = $this->aggregateDistribution(
            $works->map(fn (Work $work): string => $this->normalizeDistributionLabel(
                $work->location,
                'Sem local definido',
            )),
        );

        return new WorkDistributions(
            $works->count(),
            $byThematicArea,
            $byLocation,
        );
    }

    private function normalizeDistributionLabel(?string $value, string $fallback): string
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', $value ?? '') ?? '');

        return $normalized !== '' ? $normalized : $fallback;
    }

    /**
     * @param  Collection<int, string>  $labels
     * @return Collection<int, DistributionItem>
     */
    private function aggregateDistribution(Collection $labels): Collection
    {
        return $labels
            ->countBy()
            ->map(fn (int $count, string $label): DistributionItem => new DistributionItem($label, $count))
            ->sort(function (DistributionItem $left, DistributionItem $right): int {
                $countOrder = $right->count <=> $left->count;

                if ($countOrder !== 0) {
                    return $countOrder;
                }

                return Str::lower($left->label) <=> Str::lower($right->label);
            })
            ->values();
    }
}
