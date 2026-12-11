<?php

namespace App\Services\Results;

use App\Data\Results\DistributionItem;
use App\Data\Results\EvaluatorProgress;
use App\Data\Results\ProgressSummary;
use App\Data\Results\WorkDistributions;
use App\Data\Results\WorkEvaluationDetails;
use App\Data\Results\WorkResult;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Symposium;
use App\Models\Work;
use App\Support\Decimal;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SymposiumResults
{
    public function summary(Symposium $symposium): ProgressSummary
    {
        $totalWorks = $symposium->works()->count();
        $absentWorks = $symposium->works()->absent()->count();
        $totalAssignments = Assignment::query()
            ->whereHas('work', fn ($query) => $query->where('symposium_id', $symposium->id)->active())
            ->count();
        $completed = Assignment::query()
            ->whereHas('work', fn ($query) => $query->where('symposium_id', $symposium->id)->active())
            ->whereHas('evaluation')
            ->count();
        $pending = $totalAssignments - $completed;
        $percent = $totalAssignments === 0 ? 0 : intdiv($completed * 100, $totalAssignments);
        $evaluatedWorks = $symposium->works()
            ->active()
            ->whereHas('assignments')
            ->whereDoesntHave('assignments', fn ($query) => $query->whereDoesntHave('evaluation'))
            ->count();
        $pendingWorks = $symposium->works()
            ->active()
            ->whereHas('assignments', fn ($query) => $query->whereDoesntHave('evaluation'))
            ->count();

        return new ProgressSummary($totalWorks, $totalAssignments, $completed, $pending, $percent, $evaluatedWorks, $pendingWorks, $absentWorks);
    }

    /** @return Collection<int, WorkResult> */
    public function ranking(Symposium $symposium): Collection
    {
        return $this->rankResults($this->buildRawResults($symposium));
    }

    /**
     * @return Collection<int, array{
     *     key: string,
     *     label: string,
     *     isEmptyType: bool,
     *     results: Collection<int, WorkResult>
     * }>
     */
    public function rankingByPresentationType(Symposium $symposium): Collection
    {
        $rawResults = $this->buildRawResults($symposium);
        if ($rawResults->isEmpty()) {
            return collect();
        }

        return $rawResults
            ->groupBy(function (array $item): string {
                $normalized = $item['work']->normalizedPresentationType();

                return $normalized !== null ? Str::lower($normalized) : '__none__';
            })
            ->map(function (Collection $items, string $key): array {
                $isNone = $key === '__none__';
                $label = $isNone
                    ? 'Sem modalidade informada'
                    : ($items->first()['work']->normalizedPresentationType() ?? 'Sem modalidade informada');

                return [
                    'key' => $key,
                    'label' => $label,
                    'isEmptyType' => $isNone,
                    'results' => $this->rankResults($items),
                ];
            })
            ->sort(function (array $left, array $right): int {
                if ($left['isEmptyType'] !== $right['isEmptyType']) {
                    return $left['isEmptyType'] ? 1 : -1;
                }

                return Str::lower($left['label']) <=> Str::lower($right['label']);
            })
            ->values();
    }

    /** @return Collection<int, Work> */
    public function absentWorks(Symposium $symposium): Collection
    {
        return $symposium->works()
            ->absent()
            ->with(['presenters', 'mainPresenter'])
            ->orderBy('code')
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, array{
     *     work: Work,
     *     presenterNames: string,
     *     receivedCount: int,
     *     expectedCount: int,
     *     finalScore: ?BigDecimal,
     *     evaluations: array<int, array<string, mixed>>
     * }>
     */
    private function buildRawResults(Symposium $symposium): Collection
    {
        $works = $symposium->works()
            ->active()
            ->with([
                'presenters',
                'assignments.evaluator',
                'assignments.evaluation.scores.criterion',
            ])
            ->get();

        return $works->map(function (Work $work): array {
            $evaluations = $work->assignments
                ->filter(fn (Assignment $assignment): bool => $assignment->evaluation !== null)
                ->map(fn (Assignment $assignment): array => [
                    'evaluator' => $assignment->evaluator->name,
                    'is_self_assigned' => (bool) $assignment->is_self_assigned,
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
    }

    /**
     * @param  Collection<int, array{
     *     work: Work,
     *     presenterNames: string,
     *     receivedCount: int,
     *     expectedCount: int,
     *     finalScore: ?BigDecimal,
     *     evaluations: array<int, array<string, mixed>>
     * }>  $results
     * @return Collection<int, WorkResult>
     */
    private function rankResults(Collection $results): Collection
    {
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

        $scoreCounts = $sorted
            ->filter(fn (array $result): bool => $result['finalScore'] !== null)
            ->countBy(fn (array $result): string => $result['finalScore']->toString());

        $position = 0;
        $previousScore = null;
        $ranked = [];

        foreach ($sorted as $result) {
            if ($result['finalScore'] !== null) {
                if ($previousScore === null || ! $result['finalScore']->isEqualTo($previousScore)) {
                    $position++;
                }
                $previousScore = $result['finalScore'];
                $isTied = ($scoreCounts[$result['finalScore']->toString()] ?? 0) > 1;
            } else {
                $position = 0;
                $isTied = false;
            }

            $ranked[] = new WorkResult(
                $position === 0 ? null : $position,
                $result['work'],
                $result['presenterNames'],
                $result['receivedCount'],
                $result['expectedCount'],
                $result['finalScore'],
                $result['evaluations'],
                $isTied,
            );
        }

        return collect($ranked);
    }

    /** @return Collection<int, EvaluatorProgress> */
    public function evaluatorProgress(Symposium $symposium): Collection
    {
        $assignments = Assignment::query()
            ->whereHas('work', fn ($query) => $query->where('symposium_id', $symposium->id)->active())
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
            ->active()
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

    public function workDetails(Symposium $symposium, Work $work): WorkEvaluationDetails
    {
        $work->load([
            'thematicArea',
            'presenters',
            'assignments.evaluator',
            'assignments.evaluation.scores.criterion',
        ]);

        $criteria = $symposium->criteria()->get();

        $assignments = $work->assignments
            ->sortBy(fn (Assignment $assignment): string => Str::lower($assignment->evaluator->name))
            ->values();

        $evaluations = $assignments
            ->filter(fn (Assignment $assignment): bool => $assignment->evaluation !== null)
            ->map(function (Assignment $assignment) use ($criteria): array {
                $evaluation = $assignment->evaluation;
                $scoresByCriterion = $evaluation->scores->keyBy('criterion_id');
                $trimmedComments = trim((string) $evaluation->comments);

                return [
                    'evaluator_name' => $assignment->evaluator->name,
                    'evaluator_email' => $assignment->evaluator->email,
                    'is_self_assigned' => (bool) $assignment->is_self_assigned,
                    'total' => $evaluation->total_score,
                    'comments' => $trimmedComments !== '' ? $trimmedComments : null,
                    'updated_at' => $evaluation->updated_at,
                    'scores' => $criteria->map(function (Criterion $criterion) use ($scoresByCriterion): array {
                        $scoreModel = $scoresByCriterion->get($criterion->id);

                        return [
                            'criterion_id' => $criterion->id,
                            'criterion' => $criterion->name,
                            'description' => $criterion->description,
                            'max_score' => $criterion->max_score,
                            'score' => $scoreModel?->score,
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        $pendingEvaluators = $assignments
            ->filter(fn (Assignment $assignment): bool => $assignment->evaluation === null)
            ->map(fn (Assignment $assignment): array => [
                'evaluator_name' => $assignment->evaluator->name,
                'evaluator_email' => $assignment->evaluator->email,
                'is_self_assigned' => (bool) $assignment->is_self_assigned,
            ])
            ->values()
            ->all();

        $finalScore = Decimal::average(collect($evaluations)->pluck('total'));
        $expectedCount = $assignments->count();
        $receivedCount = count($evaluations);

        return new WorkEvaluationDetails(
            $work,
            $finalScore,
            $receivedCount,
            $expectedCount,
            $expectedCount - $receivedCount,
            $evaluations,
            $pendingEvaluators,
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
