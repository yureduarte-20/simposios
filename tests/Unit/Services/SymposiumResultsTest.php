<?php

namespace Tests\Unit\Services;

use App\Enums\WorkStatus;
use App\Enums\WorkTypePresentation;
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
        $this->assertSame(1, $summary->evaluatedWorks);
        $this->assertSame(1, $summary->pendingWorks);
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
        $this->assign($works[0], $evaluators[1], '8.00', $criteria[0], selfAssigned: true);
        $this->assign($works[0], $evaluators[2], '8.00', $criteria[0]);
        $this->assign($works[0], $evaluators[3]);
        $this->assign($works[1], $evaluators[0], '8.00', $criteria[0]);
        $this->assign($works[2], $evaluators[1], '8.00', $criteria[0]);
        $this->assign($works[3], $evaluators[2]);
        Presenter::factory()->main()->for($works[0])->create(['name' => 'Apresentadora Principal']);

        $ranking = app(SymposiumResults::class)->ranking($symposium);

        $this->assertSame(['Empate 8 A', 'Empate 8 B', 'Média 7,67', 'Sem nota'], $ranking->pluck('work.title')->all());
        $this->assertSame([1, 1, 2, null], $ranking->pluck('position')->all());
        $this->assertSame([true, true, false, false], $ranking->pluck('isTied')->all());
        $this->assertSame('8.00', $ranking[0]->finalScore->toString());
        $this->assertSame('7.67', $ranking[2]->finalScore->toString());
        $this->assertNull($ranking[3]->finalScore);
        $this->assertSame(4, $ranking[2]->expectedCount);
        $this->assertSame(3, $ranking[2]->receivedCount);
        $this->assertStringContainsString('Apresentadora Principal', $ranking[2]->presenterNames);
        $this->assertSame('Avaliador 1', $ranking[2]->evaluations[0]['evaluator']);
        $this->assertFalse($ranking[2]->evaluations[0]['is_self_assigned']);
        $this->assertTrue($ranking[2]->evaluations[1]['is_self_assigned']);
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
        $this->assertSame(0, $results->summary($symposium)->evaluatedWorks);
        $this->assertSame(0, $results->summary($symposium)->pendingWorks);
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

    public function test_work_details_consolidates_evaluations_criteria_comments_and_pending_evaluators(): void
    {
        $symposium = Symposium::factory()->active()->create();
        $criterionOne = Criterion::factory()->for($symposium)->create([
            'name' => 'Metodologia',
            'max_score' => '6.00',
            'display_order' => 1,
        ]);
        $criterionTwo = Criterion::factory()->for($symposium)->create([
            'name' => 'Clareza',
            'max_score' => '4.00',
            'display_order' => 2,
        ]);

        $work = Work::factory()->for($symposium)->create([
            'code' => 'TRB-010',
            'title' => 'Pesquisa Aplicada',
        ]);
        $unassignedWork = Work::factory()->for($symposium)->create([
            'code' => 'TRB-011',
            'title' => 'Trabalho Sem Atribuições',
        ]);

        $evaluatorOne = User::factory()->evaluator()->create(['name' => 'Bruno Silva']);
        $evaluatorTwo = User::factory()->evaluator()->create(['name' => 'Ana Souza']);
        $pendingEvaluator = User::factory()->evaluator()->create(['name' => 'Carlos Pendente']);

        $assignmentOne = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluatorOne->id]);
        $assignmentTwo = Assignment::factory()->selfAssigned()->create(['work_id' => $work->id, 'evaluator_id' => $evaluatorTwo->id]);
        Assignment::factory()->selfAssigned()->create(['work_id' => $work->id, 'evaluator_id' => $pendingEvaluator->id]);

        $evaluationOne = Evaluation::factory()->for($assignmentOne)->create([
            'total_score' => '7.00',
            'comments' => '   ',
        ]);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationOne->id, 'criterion_id' => $criterionOne->id, 'score' => '4.00']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationOne->id, 'criterion_id' => $criterionTwo->id, 'score' => '3.00']);

        $evaluationTwo = Evaluation::factory()->for($assignmentTwo)->create([
            'total_score' => '8.00',
            'comments' => 'Excelente apresentação.',
        ]);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationTwo->id, 'criterion_id' => $criterionOne->id, 'score' => '5.00']);
        // Critério 2 propositalmente sem registro para validar null

        $details = app(SymposiumResults::class)->workDetails($symposium, $work);

        $this->assertSame('7.50', $details->finalScore?->toString());
        $this->assertSame(2, $details->receivedCount);
        $this->assertSame(3, $details->expectedCount);
        $this->assertSame(1, $details->pendingCount);

        $this->assertCount(2, $details->evaluations);
        $this->assertSame('Ana Souza', $details->evaluations[0]['evaluator_name']);
        $this->assertTrue($details->evaluations[0]['is_self_assigned']);
        $this->assertSame('8.00', $details->evaluations[0]['total']->toString());
        $this->assertSame('Excelente apresentação.', $details->evaluations[0]['comments']);
        $this->assertSame('Metodologia', $details->evaluations[0]['scores'][0]['criterion']);
        $this->assertSame('5.00', $details->evaluations[0]['scores'][0]['score']?->toString());
        $this->assertSame('Clareza', $details->evaluations[0]['scores'][1]['criterion']);
        $this->assertNull($details->evaluations[0]['scores'][1]['score']);

        $this->assertSame('Bruno Silva', $details->evaluations[1]['evaluator_name']);
        $this->assertFalse($details->evaluations[1]['is_self_assigned']);
        $this->assertNull($details->evaluations[1]['comments']);

        $this->assertCount(1, $details->pendingEvaluators);
        $this->assertSame('Carlos Pendente', $details->pendingEvaluators[0]['evaluator_name']);
        $this->assertTrue($details->pendingEvaluators[0]['is_self_assigned']);

        $emptyDetails = app(SymposiumResults::class)->workDetails($symposium, $unassignedWork);
        $this->assertNull($emptyDetails->finalScore);
        $this->assertSame(0, $emptyDetails->receivedCount);
        $this->assertSame(0, $emptyDetails->expectedCount);
        $this->assertSame(0, $emptyDetails->pendingCount);
        $this->assertSame([], $emptyDetails->evaluations);
        $this->assertSame([], $emptyDetails->pendingEvaluators);
    }

    public function test_work_details_queries_do_not_grow_with_number_of_evaluators(): void
    {
        $symposium = Symposium::factory()->active()->create();
        [$works, $evaluators, $criteria] = $this->createWorksAndEvaluators($symposium, 1, 20);
        $work = $works[0];

        foreach (array_slice($evaluators, 0, 2) as $evaluator) {
            $this->assign($work, $evaluator, '8.00', $criteria[0]);
        }

        $smallCount = $this->countWorkDetailsQueries($symposium, $work->id);

        foreach (array_slice($evaluators, 2) as $evaluator) {
            $this->assign($work, $evaluator, '8.00', $criteria[0]);
        }

        $largeCount = $this->countWorkDetailsQueries($symposium, $work->id);

        $this->assertSame($smallCount, $largeCount);
    }

    public function test_ranking_by_presentation_type_groups_restarts_positions_places_nulls_last_and_excludes_absent(): void
    {
        $symposium = Symposium::factory()->active()->create();
        [$works, $evaluators, $criteria] = $this->createWorksAndEvaluators($symposium, 6, 1);

        $works[0]->update(['code' => 'OR-1', 'title' => 'Oral Segundo', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);
        $works[1]->update(['code' => 'OR-2', 'title' => 'Oral Primeiro', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);
        $works[2]->update(['code' => 'BN-1', 'title' => 'Banner Único', 'type_presentation' => WorkTypePresentation::BANNER]);
        $works[3]->update(['code' => 'NN-1', 'title' => 'Sem Modalidade Avaliado', 'type_presentation' => null]);
        $works[4]->update(['code' => 'NN-2', 'title' => 'Vazio Pendente', 'type_presentation' => null]);
        $works[5]->update(['code' => 'AB-1', 'title' => 'Oral Ausente', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);
        $works[5]->forceFill(['status' => WorkStatus::Absent])->save();

        $this->assign($works[0], $evaluators[0], '7.50', $criteria[0]);
        $this->assign($works[1], $evaluators[0], '9.20', $criteria[0]);
        $this->assign($works[2], $evaluators[0], '8.10', $criteria[0]);
        $this->assign($works[3], $evaluators[0], '6.50', $criteria[0]);
        $this->assign($works[4], $evaluators[0]);
        $this->assign($works[5], $evaluators[0], '10.00', $criteria[0]);

        $groups = app(SymposiumResults::class)->rankingByPresentationType($symposium);

        $this->assertSame(
            [
                WorkTypePresentation::ORAL_PRESENCIAL->label(),
                WorkTypePresentation::BANNER->label(),
                'Sem modalidade informada',
            ],
            $groups->pluck('label')->all(),
        );

        $oralGroup = $groups[0]['results'];
        $this->assertSame([1, 2], $oralGroup->pluck('position')->all());
        $this->assertSame(['Oral Primeiro', 'Oral Segundo'], $oralGroup->pluck('work.title')->all());
        $this->assertNotContains('Oral Ausente', $oralGroup->pluck('work.title')->all());

        $bannerGroup = $groups[1]['results'];
        $this->assertSame([1], $bannerGroup->pluck('position')->all());
        $this->assertSame(['Banner Único'], $bannerGroup->pluck('work.title')->all());

        $noneGroup = $groups[2]['results'];
        $this->assertTrue($groups[2]['isEmptyType']);
        $this->assertSame([1, null], $noneGroup->pluck('position')->all());
        $this->assertSame(['Sem Modalidade Avaliado', 'Vazio Pendente'], $noneGroup->pluck('work.title')->all());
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

    private function assign(Work $work, User $evaluator, string|int|null $score = null, ?Criterion $criterion = null, bool $selfAssigned = false): Assignment
    {
        $assignment = Assignment::create([
            'work_id' => $work->id,
            'evaluator_id' => $evaluator->id,
            'is_self_assigned' => $selfAssigned,
        ]);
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

    private function countWorkDetailsQueries(Symposium $symposium, int $workId): int
    {
        $work = Work::query()->findOrFail($workId);
        $count = 0;

        DB::listen(function (QueryExecuted $query) use (&$count): void {
            if (
                str_contains($query->sql, 'works')
                || str_contains($query->sql, 'thematic_areas')
                || str_contains($query->sql, 'presenters')
                || str_contains($query->sql, 'assignments')
                || str_contains($query->sql, 'evaluations')
                || str_contains($query->sql, 'evaluation_scores')
                || str_contains($query->sql, 'criteria')
                || str_contains($query->sql, 'users')
            ) {
                $count++;
            }
        });

        app(SymposiumResults::class)->workDetails($symposium, $work);

        return $count;
    }
}
