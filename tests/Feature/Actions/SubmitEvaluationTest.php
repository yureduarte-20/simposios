<?php

namespace Tests\Feature\Actions;

use App\Actions\Evaluations\SubmitEvaluation;
use App\Exceptions\EvaluationNotAllowedException;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SubmitEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private SubmitEvaluation $action;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);

        $this->action = app(SubmitEvaluation::class);
    }

    /**
     * @return array{symposium: Symposium, criteria: array<int, Criterion>, assignment: Assignment}
     */
    private function createActiveScenario(): array
    {
        $symposium = Symposium::factory()->active()->create();

        $c1 = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Coerência',
            'max_score' => '2.00',
            'display_order' => 1,
        ]);
        $c2 = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Domínio no Assunto',
            'max_score' => '3.00',
            'display_order' => 2,
        ]);
        $c3 = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Metodologia',
            'max_score' => '3.00',
            'display_order' => 3,
        ]);
        $c4 = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Apresentação Visual',
            'max_score' => '2.00',
            'display_order' => 4,
        ]);

        $work = Work::factory()->for($symposium)->create();
        $evaluator = User::factory()->create();
        $evaluator->assignRole('evaluator');

        $assignment = Assignment::create([
            'work_id' => $work->id,
            'evaluator_id' => $evaluator->id,
        ]);

        return [
            'symposium' => $symposium,
            'criteria' => [$c1, $c2, $c3, $c4],
            'assignment' => $assignment,
        ];
    }

    public function test_valid_submission_persists_evaluation_and_scores_with_exact_total(): void
    {
        ['symposium' => $symposium, 'criteria' => [$c1, $c2, $c3, $c4], 'assignment' => $assignment] = $this->createActiveScenario();

        $this->assertFalse($symposium->hasEvaluations());

        $evaluation = $this->action->handle($assignment, [
            $c1->id => '1,75',
            $c2->id => '2.5',
            $c3->id => '3.00',
            $c4->id => '2',
        ], '  Excelente apresentação.  ');

        $this->assertDatabaseCount('evaluations', 1);
        $this->assertDatabaseCount('evaluation_scores', 4);
        $this->assertInstanceOf(BigDecimal::class, $evaluation->total_score);
        $this->assertSame('9.25', $evaluation->total_score->toString());
        $this->assertSame('Excelente apresentação.', $evaluation->comments);
        $this->assertTrue($evaluation->assignment->is($assignment));
        $this->assertCount(4, $evaluation->scores);
        $this->assertTrue($symposium->hasEvaluations());
    }

    public function test_resubmission_for_same_assignment_updates_without_duplicating(): void
    {
        ['criteria' => [$c1, $c2, $c3, $c4], 'assignment' => $assignment] = $this->createActiveScenario();

        $first = $this->action->handle($assignment, [
            $c1->id => '1.00',
            $c2->id => '2.00',
            $c3->id => '2.00',
            $c4->id => '1.00',
        ], 'Primeira nota');

        $second = $this->action->handle($assignment, [
            $c1->id => '2.00',
            $c2->id => '3.00',
            $c3->id => '2.50',
            $c4->id => '1.50',
        ], '');

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('evaluations', 1);
        $this->assertDatabaseCount('evaluation_scores', 4);
        $this->assertSame('9.00', $second->total_score->toString());
        $this->assertNull($second->comments);
        $this->assertTrue($assignment->evaluation->is($second));
    }

    public function test_rejects_scores_above_max_negative_three_decimals_missing_or_foreign_criterion(): void
    {
        ['criteria' => [$c1, $c2, $c3, $c4], 'assignment' => $assignment] = $this->createActiveScenario();
        $foreignCriterion = Criterion::factory()->create(['max_score' => '2.00']);

        // Acima do max_score
        try {
            $this->action->handle($assignment, [
                $c1->id => '2.01',
                $c2->id => '2.00',
                $c3->id => '2.00',
                $c4->id => '1.00',
            ]);
            $this->fail('Expected ValidationException for score above max_score.');
        } catch (ValidationException $e) {
            $this->assertSame(
                'A nota de Coerência deve estar entre 0,00 e 2,00.',
                $e->errors()["scores.{$c1->id}"][0],
            );
        }

        // Negativa, 3 casas e faltando critério
        try {
            $this->action->handle($assignment, [
                $c1->id => '-0.50',
                $c2->id => '2.125',
                $c3->id => '2.00',
            ]);
            $this->fail('Expected ValidationException for invalid formats and missing criterion.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey("scores.{$c1->id}", $e->errors());
            $this->assertArrayHasKey("scores.{$c2->id}", $e->errors());
            $this->assertArrayHasKey("scores.{$c4->id}", $e->errors());
        }

        // Critério de outro simpósio
        try {
            $this->action->handle($assignment, [
                $c1->id => '1.00',
                $c2->id => '2.00',
                $c3->id => '2.00',
                $c4->id => '1.00',
                $foreignCriterion->id => '1.00',
            ]);
            $this->fail('Expected ValidationException for foreign criterion.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey("scores.{$foreignCriterion->id}", $e->errors());
        }

        $this->assertDatabaseCount('evaluations', 0);
        $this->assertDatabaseCount('evaluation_scores', 0);
    }

    public function test_draft_and_closed_symposia_throw_evaluation_not_allowed_exception(): void
    {
        $draftSymposium = Symposium::factory()->create();
        Criterion::factory()->create(['symposium_id' => $draftSymposium->id, 'max_score' => '10.00']);
        $draftAssignment = Assignment::factory()->for(Work::factory()->for($draftSymposium))->create();

        try {
            $this->action->handle($draftAssignment, []);
            $this->fail('Expected EvaluationNotAllowedException for draft symposium.');
        } catch (EvaluationNotAllowedException $e) {
            $this->assertSame('Este simpósio ainda não foi aberto para avaliações.', $e->getMessage());
        }

        $closedSymposium = Symposium::factory()->closed()->create();
        Criterion::factory()->create(['symposium_id' => $closedSymposium->id, 'max_score' => '10.00']);
        $closedAssignment = Assignment::factory()->for(Work::factory()->for($closedSymposium))->create();

        try {
            $this->action->handle($closedAssignment, []);
            $this->fail('Expected EvaluationNotAllowedException for closed symposium.');
        } catch (EvaluationNotAllowedException $e) {
            $this->assertSame('Este simpósio está encerrado e não aceita alterações.', $e->getMessage());
        }
    }

    public function test_transaction_rolls_back_on_mid_save_failure(): void
    {
        ['criteria' => [$c1, $c2, $c3, $c4], 'assignment' => $assignment] = $this->createActiveScenario();

        Evaluation::saved(function (): void {
            throw new RuntimeException('Falha simulada ao persistir nota.');
        });

        try {
            try {
                $this->action->handle($assignment, [
                    $c1->id => '2.00',
                    $c2->id => '3.00',
                    $c3->id => '3.00',
                    $c4->id => '2.00',
                ]);
                $this->fail('Expected RuntimeException during simulated failure.');
            } catch (RuntimeException $e) {
                $this->assertSame('Falha simulada ao persistir nota.', $e->getMessage());
            }
        } finally {
            Evaluation::flushEventListeners();
        }

        $this->assertDatabaseCount('evaluations', 0);
        $this->assertDatabaseCount('evaluation_scores', 0);
    }

    public function test_symposium_has_evaluations_is_scoped_per_symposium(): void
    {
        ['symposium' => $symposiumA, 'criteria' => [$c1, $c2, $c3, $c4], 'assignment' => $assignmentA] = $this->createActiveScenario();
        $symposiumB = Symposium::factory()->active()->create();

        $this->assertFalse($symposiumA->hasEvaluations());
        $this->assertFalse($symposiumB->hasEvaluations());

        $this->action->handle($assignmentA, [
            $c1->id => '2.00',
            $c2->id => '2.00',
            $c3->id => '2.00',
            $c4->id => '2.00',
        ]);

        $this->assertTrue($symposiumA->hasEvaluations());
        $this->assertFalse($symposiumB->hasEvaluations());
    }
}
