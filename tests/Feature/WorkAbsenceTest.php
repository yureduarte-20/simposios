<?php

namespace Tests\Feature;

use App\Actions\Evaluations\SubmitEvaluation;
use App\Enums\WorkStatus;
use App\Exceptions\EvaluationNotAllowedException;
use App\Livewire\Evaluator\EvaluationForm;
use App\Livewire\Evaluator\MyWorks;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use App\Services\Results\SymposiumResults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkAbsenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_admin_can_mark_work_absent_and_reactivate_it_on_work_show_page(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create(['title' => 'Trabalho de Campo']);

        $this->assertSame(WorkStatus::Active, $work->fresh()->status);
        $this->assertFalse($work->fresh()->isAbsent());

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $work]))
            ->assertOk()
            ->assertSee('Declarar Ausente')
            ->assertDontSee('Reativar Trabalho');

        $this->actingAs($admin)
            ->patch(route('admin.symposia.works.mark-absent', [$symposium, $work]))
            ->assertRedirect(route('admin.symposia.works.show', [$symposium, $work]));

        $this->assertSame(WorkStatus::Absent, $work->fresh()->status);
        $this->assertTrue($work->fresh()->isAbsent());

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $work]))
            ->assertOk()
            ->assertSee('Ausente')
            ->assertSee('Reativar Trabalho')
            ->assertDontSee('Declarar Ausente');

        $this->actingAs($admin)
            ->patch(route('admin.symposia.works.reactivate', [$symposium, $work]))
            ->assertRedirect(route('admin.symposia.works.show', [$symposium, $work]));

        $this->assertSame(WorkStatus::Active, $work->fresh()->status);
        $this->assertFalse($work->fresh()->isAbsent());
    }

    public function test_linked_evaluator_can_mark_work_absent_on_active_symposium(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $work = Work::factory()->for($symposium)->create(['title' => 'Apresentação Oral']);
        Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        $this->actingAs($evaluator)
            ->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSee('Apresentador Ausente');

        $this->actingAs($evaluator)
            ->post(route('evaluation.mark-absent', $work))
            ->assertRedirect(route('evaluation.show', $work));

        $this->assertTrue($work->fresh()->isAbsent());

        $this->actingAs($evaluator)
            ->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSee('Trabalho declarado como ausente')
            ->assertDontSee('Salvar avaliação');
    }

    public function test_scoring_is_blocked_on_backend_and_livewire_when_work_is_absent(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00', 'display_order' => 1]);
        $work = Work::factory()->for($symposium)->absent()->create();
        $assignment = Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        $this->assertTrue(Gate::forUser($evaluator)->denies('evaluation.submit', $work));
        $this->assertTrue(Gate::forUser($evaluator)->denies('evaluation.self-assign', $work));

        Livewire::actingAs($evaluator)
            ->test(EvaluationForm::class, ['work' => $work])
            ->set('scores.'.$criterion->id, '8.00')
            ->call('save')
            ->assertForbidden();

        try {
            app(SubmitEvaluation::class)->handle($assignment, [$criterion->id => '8.00']);
            $this->fail('SubmitEvaluation deve bloquear lançamento de nota em trabalho ausente.');
        } catch (EvaluationNotAllowedException $exception) {
            $this->assertSame(
                'Este trabalho foi declarado como ausente e não aceita lançamento de notas.',
                $exception->getMessage(),
            );
        }

        $this->assertDatabaseCount('evaluations', 0);
    }

    public function test_unlinked_evaluator_and_draft_or_closed_symposia_block_marking_absent(): void
    {
        $evaluator = User::factory()->evaluator()->create();

        $unlinkedActive = Symposium::factory()->active()->create();
        $draftSymposium = Symposium::factory()->create();
        $closedSymposium = Symposium::factory()->closed()->create();

        $draftSymposium->evaluators()->attach($evaluator->id);
        $closedSymposium->evaluators()->attach($evaluator->id);

        $unlinkedWork = Work::factory()->for($unlinkedActive)->create();
        $draftWork = Work::factory()->for($draftSymposium)->create();
        $closedWork = Work::factory()->for($closedSymposium)->create();

        $this->actingAs($evaluator)
            ->post(route('evaluation.mark-absent', $unlinkedWork))
            ->assertForbidden();

        $this->actingAs($evaluator)
            ->post(route('evaluation.mark-absent', $draftWork))
            ->assertForbidden();

        $this->actingAs($evaluator)
            ->post(route('evaluation.mark-absent', $closedWork))
            ->assertForbidden();

        $this->assertFalse($unlinkedWork->fresh()->isAbsent());
        $this->assertFalse($draftWork->fresh()->isAbsent());
        $this->assertFalse($closedWork->fresh()->isAbsent());

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $closedWork->forceFill(['status' => WorkStatus::Absent])->save();

        $this->actingAs($admin)
            ->patch(route('admin.symposia.works.reactivate', [$closedSymposium, $closedWork]))
            ->assertRedirect(route('admin.symposia.works.show', [$closedSymposium, $closedWork]))
            ->assertSessionHasErrors('form');

        $this->assertTrue($closedWork->fresh()->isAbsent());
    }

    public function test_absent_works_are_excluded_from_progress_metrics_and_ranking_and_badged_in_my_works(): void
    {
        $evaluator = User::factory()->evaluator()->create(['name' => 'Avaliador Teste']);
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00', 'display_order' => 1]);

        $evaluatedWork = Work::factory()->for($symposium)->create(['code' => 'TRB-01', 'title' => 'Trabalho Avaliado']);
        $pendingWork = Work::factory()->for($symposium)->create(['code' => 'TRB-02', 'title' => 'Trabalho Pendente']);
        $absentPendingWork = Work::factory()->for($symposium)->absent()->create(['code' => 'TRB-03', 'title' => 'Trabalho Ausente']);

        $doneAssignment = Assignment::create(['work_id' => $evaluatedWork->id, 'evaluator_id' => $evaluator->id]);
        $evaluation = Evaluation::factory()->for($doneAssignment)->create(['total_score' => '9.00']);
        EvaluationScore::factory()->create([
            'evaluation_id' => $evaluation->id,
            'criterion_id' => $criterion->id,
            'score' => '9.00',
        ]);

        Assignment::create(['work_id' => $pendingWork->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $absentPendingWork->id, 'evaluator_id' => $evaluator->id]);

        $results = app(SymposiumResults::class);
        $summary = $results->summary($symposium);

        $this->assertSame(3, $summary->totalWorks);
        $this->assertSame(2, $summary->totalAssignments);
        $this->assertSame(1, $summary->completedEvaluations);
        $this->assertSame(1, $summary->pendingEvaluations);
        $this->assertSame(50, $summary->completionPercent);
        $this->assertSame(1, $summary->evaluatedWorks);
        $this->assertSame(1, $summary->pendingWorks);
        $this->assertSame(1, $summary->absentWorks);

        $rankingTitles = $results->ranking($symposium)->pluck('work.title')->all();
        $this->assertSame(['Trabalho Avaliado', 'Trabalho Pendente'], $rankingTitles);
        $this->assertNotContains('Trabalho Ausente', $rankingTitles);

        $progress = $results->evaluatorProgress($symposium)->firstWhere('name', 'Avaliador Teste');
        $this->assertSame(2, $progress->assigned);
        $this->assertSame(1, $progress->completed);
        $this->assertSame(1, $progress->pending);

        Livewire::actingAs($evaluator)->test(MyWorks::class)
            ->assertSee('1 de 2 trabalhos avaliados')
            ->assertSee('Trabalho Ausente')
            ->assertSee('Ausente');
    }
}
