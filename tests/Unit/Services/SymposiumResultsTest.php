<?php

namespace Tests\Unit\Services;

use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\ThematicArea;
use App\Models\User;
use App\Models\Work;
use App\Services\Results\SymposiumResults;
use Brick\Math\BigDecimal;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SymposiumResultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_summary_counts_assignments_and_completed_evaluations_with_floor_percentage(): void
    {
        $symposium = Symposium::factory()->create();
        [$works, $evaluators, $criteria] = $this->createWorksAndEvaluators($symposium, 2, 3);
        $this->assign($works[0], $evaluators[0], 7, $criteria[0]);
        $this->assign($works[0], $evaluators[1], 8, $criteria[0]);
        $this->assign($works[1], $evaluators[0]);

        $summary = app(SymposiumResults::class)->summary($symposium);

        $this->assertSame(2, $summary->totalWorks);
        $this->assertSame(3, $summary->totalAssignments);
        $this->assertSame(2, $summary->completedEvaluations);
        $this->assertSame(1, $summary->pendingEvaluations);
        $this->assertSame(66, $summary->completionPercent);
    }

    public function test_ranking_averages_only_finished_evaluations_and_shares_positions_for_ties(): void
    {
        $symposium = Symposium::factory()->create();
        [$works, $evaluators, $criteria] = $this->createWorksAndEvaluators($symposium, 4, 4);
        $works[0]->update(['code' => 'A-1', 'title' => 'Média 7,67']);
        $works[1]->update(['code' => 'A-2', 'title' => 'Empate 8 A']);
        $works[2]->update(['code' => 'A-3', 'title' => 'Empate 8 B']);
        $works[3]->update(['code' => 'Z-1', 'title' => 'Sem nota']);

        $this->assign($works[0], $evaluators[0], '7.00', $criteria[0]);
        $this->assign($works[0], $evaluators[1], '8.00', $criteria[0]);
        $this->assign($works[0], $evaluators[2], '8.00', $criteria[0]);
        $this->assign($works[0], $evaluators[3]);
        $this->assign($works[1], $evaluators[0], '8.00', $criteria[0]);
        $this->assign($works[2], $evaluators[1], '8.00', $criteria[0]);
        $this->assign($works[3], $evaluators[2]);
        Presenter::factory()->main()->for($works[0])->create(['name' => 'Apresentadora Principal']);

        $ranking = app(SymposiumResults::class)->ranking($symposium);

        $this->assertSame(['Empate 8 A', 'Empate 8 B', 'Média 7,67', 'Sem nota'], $ranking->pluck('work.title')->all());
        $this->assertSame([1, 1, 3, null], $ranking->pluck('position')->all());
        $this->assertSame('8.00', $ranking[0]->finalScore->toString());
        $this->assertSame('7.67', $ranking[2]->finalScore->toString());
        $this->assertNull($ranking[3]->finalScore);
        $this->assertSame(4, $ranking[2]->expectedCount);
        $this->assertSame(3, $ranking[2]->receivedCount);
        $this->assertStringContainsString('Apresentadora Principal', $ranking[2]->presenterNames);
        $this->assertSame('Avaliador 1', $ranking[2]->evaluations[0]['evaluator']);
        $this->assertInstanceOf(BigDecimal::class, $ranking[2]->evaluations[0]['scores'][0]['score']);
    }

    public function test_evaluator_progress_counts_only_evaluators_with_assignments_in_the_symposium(): void
    {
        $symposium = Symposium::factory()->create();
        [$works, $evaluators, $criteria] = $this->createWorksAndEvaluators($symposium, 2, 3);
        $this->assign($works[0], $evaluators[0], 6, $criteria[0]);
        $this->assign($works[1], $evaluators[0]);
        $this->assign($works[1], $evaluators[1], 9, $criteria[0]);

        $progress = app(SymposiumResults::class)->evaluatorProgress($symposium);

        $this->assertCount(2, $progress);
        $first = $progress->firstWhere('name', 'Avaliador 1');
        $this->assertSame(2, $first->assigned);
        $this->assertSame(1, $first->completed);
        $this->assertSame(1, $first->pending);
        $second = $progress->firstWhere('name', 'Avaliador 2');
        $this->assertSame(1, $second->assigned);
        $this->assertSame(1, $second->completed);
        $this->assertSame(0, $second->pending);
    }

    public function test_empty_symposium_has_zero_completion_percent_and_empty_ranking(): void
    {
        $symposium = Symposium::factory()->create();
        $results = app(SymposiumResults::class);

        $this->assertSame(0, $results->summary($symposium)->completionPercent);
        $this->assertSame(0, $results->summary($symposium)->totalAssignments);
        $this->assertCount(0, $results->ranking($symposium));
        $this->assertCount(0, $results->evaluatorProgress($symposium));
        $distributions = $results->distributions($symposium);
        $this->assertSame(0, $distributions->totalWorks);
        $this->assertCount(0, $distributions->byThematicArea);
        $this->assertCount(0, $distributions->byLocation);
    }

    public function test_distributions_aggregate_works_by_thematic_area_and_location_with_fallbacks_and_sorting(): void
    {
        $symposium = Symposium::factory()->create();
        $agro = ThematicArea::create([
            'symposium_id' => $symposium->id,
            'name' => 'Agroecologia',
            'normalized_name' => 'agroecologia',
        ]);
        $zootecnia = ThematicArea::create([
            'symposium_id' => $symposium->id,
            'name' => 'Zootecnia',
            'normalized_name' => 'zootecnia',
        ]);
        $botanica = ThematicArea::create([
            'symposium_id' => $symposium->id,
            'name' => 'Botânica',
            'normalized_name' => 'botânica',
        ]);

        Work::factory()->for($symposium)->create([
            'thematic_area_id' => $agro->id,
            'location' => '  Sala   A ',
        ]);
        Work::factory()->for($symposium)->create([
            'thematic_area_id' => $agro->id,
            'location' => 'Sala A',
        ]);
        Work::factory()->for($symposium)->create([
            'thematic_area_id' => $zootecnia->id,
            'location' => 'Auditório',
        ]);
        Work::factory()->for($symposium)->create([
            'thematic_area_id' => $botanica->id,
            'location' => '   ',
        ]);
        Work::factory()->for($symposium)->create([
            'thematic_area_id' => null,
            'location' => null,
        ]);

        $distributions = app(SymposiumResults::class)->distributions($symposium);

        $this->assertSame(5, $distributions->totalWorks);
        $this->assertSame(
            [
                ['Agroecologia', 2],
                ['Botânica', 1],
                ['Sem área temática', 1],
                ['Zootecnia', 1],
            ],
            $distributions->byThematicArea
                ->map(fn ($item): array => [$item->label, $item->count])
                ->all(),
        );
        $this->assertSame(
            [
                ['Sala A', 2],
                ['Sem local definido', 2],
                ['Auditório', 1],
            ],
            $distributions->byLocation
                ->map(fn ($item): array => [$item->label, $item->count])
                ->all(),
        );
    }

    public function test_distribution_queries_do_not_grow_with_number_of_works(): void
    {
        $symposium = Symposium::factory()->create();
        $area = ThematicArea::create([
            'symposium_id' => $symposium->id,
            'name' => 'Ciências Agrárias',
            'normalized_name' => 'ciências agrárias',
        ]);

        foreach (range(1, 5) as $number) {
            Work::factory()->for($symposium)->create([
                'code' => 'DST-'.$number,
                'thematic_area_id' => $area->id,
                'location' => 'Bloco '.$number,
            ]);
        }

        $smallCount = $this->countDistributionQueries($symposium);

        foreach (range(6, 50) as $number) {
            Work::factory()->for($symposium)->create([
                'code' => 'DST-'.$number,
                'thematic_area_id' => $area->id,
                'location' => 'Bloco '.($number % 5),
            ]);
        }

        $largeCount = $this->countDistributionQueries($symposium);

        $this->assertSame($smallCount, $largeCount);
    }

    public function test_result_queries_do_not_grow_with_number_of_works(): void
    {
        $symposium = Symposium::factory()->create();
        [$works, $evaluators] = $this->createWorksAndEvaluators($symposium, 5, 1);
        foreach ($works as $work) {
            $this->assign($work, $evaluators[0]);
        }
        $smallCount = $this->countRankingQueries($symposium);

        foreach (range(6, 50) as $number) {
            $work = Work::factory()->for($symposium)->create(['code' => 'TRB-'.$number]);
            $this->assign($work, $evaluators[0]);
        }
        $largeCount = $this->countRankingQueries($symposium);

        $this->assertSame($smallCount, $largeCount);
    }

    /** @return array{array<int, Work>, array<int, User>, array<int, Criterion>} */
    private function createWorksAndEvaluators(Symposium $symposium, int $workCount, int $evaluatorCount): array
    {
        $works = [];
        foreach (range(1, $workCount) as $number) {
            $works[] = Work::factory()->for($symposium)->create(['code' => 'TRB-'.$number, 'title' => 'Trabalho '.$number]);
        }
        $evaluators = [];
        foreach (range(1, $evaluatorCount) as $number) {
            $evaluator = User::factory()->create(['name' => 'Avaliador '.$number]);
            $evaluator->assignRole('evaluator');
            $evaluators[] = $evaluator;
        }
        $criteria = [Criterion::factory()->for($symposium)->create(['name' => 'Critério', 'max_score' => '10.00', 'display_order' => 1])];

        return [$works, $evaluators, $criteria];
    }

    private function assign(Work $work, User $evaluator, string|int|null $score = null, ?Criterion $criterion = null): Assignment
    {
        $assignment = Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
        if ($score !== null && $criterion !== null) {
            $evaluation = Evaluation::factory()->create(['assignment_id' => $assignment->id, 'total_score' => (string) $score]);
            EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criterion->id, 'score' => (string) $score]);
        }

        return $assignment;
    }

    private function countRankingQueries(Symposium $symposium): int
    {
        $count = 0;
        DB::listen(function (QueryExecuted $query) use (&$count): void {
            if (str_contains($query->sql, 'works') || str_contains($query->sql, 'presenters') || str_contains($query->sql, 'assignments') || str_contains($query->sql, 'evaluations') || str_contains($query->sql, 'evaluation_scores') || str_contains($query->sql, 'criteria') || str_contains($query->sql, 'users')) {
                $count++;
            }
        });

        app(SymposiumResults::class)->ranking($symposium);

        return $count;
    }

    private function countDistributionQueries(Symposium $symposium): int
    {
        $count = 0;
        DB::listen(function (QueryExecuted $query) use (&$count): void {
            if (str_contains($query->sql, 'works') || str_contains($query->sql, 'thematic_areas')) {
                $count++;
            }
        });

        app(SymposiumResults::class)->distributions($symposium);

        return $count;
    }
}
