<?php

namespace Tests\Feature\Admin;

use App\Enums\SymposiumStatus;
use App\Livewire\Admin\Results\RankingTable;
use App\Livewire\Admin\Works\WorkEvaluatorsManager;
use App\Livewire\Admin\Works\WorkTable;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\ThematicArea;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_admin_can_view_work_details_with_criterion_scores_and_observations(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $symposium = Symposium::factory()->active()->create([
            'name' => 'SICABAM',
            'edition' => 'I',
        ]);

        $area = ThematicArea::create([
            'symposium_id' => $symposium->id,
            'name' => 'Ciências Agrárias',
            'normalized_name' => 'ciências agrárias',
        ]);

        $criterionOne = Criterion::factory()->for($symposium)->create([
            'name' => 'Relevância científica',
            'description' => 'Qualidade e originalidade da pesquisa.',
            'max_score' => '6.00',
            'display_order' => 1,
        ]);
        $criterionTwo = Criterion::factory()->for($symposium)->create([
            'name' => 'Apresentação oral',
            'description' => null,
            'max_score' => '4.00',
            'display_order' => 2,
        ]);

        $work = Work::factory()->for($symposium)->create([
            'code' => 'TRB-101',
            'title' => 'Manejo Sustentável na Amazônia',
            'thematic_area_id' => $area->id,
            'location' => 'Auditório Central',
            'schedule' => '2026-12-10 14:00:00',
        ]);
        $work->presenters()->delete();
        Presenter::factory()->main()->for($work)->create([
            'name' => 'Ana Principal',
            'email' => 'ana@ufopa.edu.br',
            'institution' => 'UFOPA',
        ]);
        Presenter::factory()->for($work)->create([
            'name' => 'Bruno Coautor',
            'email' => null,
            'institution' => null,
            'is_main' => false,
        ]);

        $evaluatorOne = User::factory()->evaluator()->create([
            'name' => 'Avaliadora Clara',
            'email' => 'clara@ufopa.edu.br',
        ]);
        $evaluatorTwo = User::factory()->evaluator()->create([
            'name' => 'Avaliador Diego',
            'email' => 'diego@ufopa.edu.br',
        ]);
        $pendingEvaluator = User::factory()->evaluator()->create([
            'name' => 'Avaliadora Helena',
            'email' => 'helena@ufopa.edu.br',
        ]);

        $assignmentOne = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluatorOne->id]);
        $assignmentTwo = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluatorTwo->id]);
        Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $pendingEvaluator->id]);

        $evaluationOne = Evaluation::factory()->for($assignmentOne)->create([
            'total_score' => '7.00',
            'comments' => 'Metodologia bem estruturada e resultados claros.',
        ]);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationOne->id, 'criterion_id' => $criterionOne->id, 'score' => '4.50']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationOne->id, 'criterion_id' => $criterionTwo->id, 'score' => '2.50']);

        $evaluationTwo = Evaluation::factory()->for($assignmentTwo)->create([
            'total_score' => '8.00',
            'comments' => null,
        ]);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluationTwo->id, 'criterion_id' => $criterionOne->id, 'score' => '5.00']);

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $work]))
            ->assertOk()
            ->assertSee('TRB-101')
            ->assertSee('Manejo Sustentável na Amazônia')
            ->assertSee('Ciências Agrárias')
            ->assertSee('Auditório Central')
            ->assertSee('10/12/2026 14:00')
            ->assertSee('Ana Principal')
            ->assertSee('Principal')
            ->assertSee('Bruno Coautor')
            ->assertSee('7,50')
            ->assertSee('2/3')
            ->assertSee('Avaliadora Clara')
            ->assertSee('Relevância científica')
            ->assertSee('Qualidade e originalidade da pesquisa.')
            ->assertSee('6,00')
            ->assertSee('4,50')
            ->assertSee('2,50')
            ->assertSee('Metodologia bem estruturada e resultados claros.')
            ->assertSee('Avaliador Diego')
            ->assertSee('5,00')
            ->assertSee('Não pontuado')
            ->assertSee('Nenhuma observação registrada por este avaliador.')
            ->assertSee('Avaliadores pendentes')
            ->assertSee('Avaliadora Helena');
    }

    public function test_work_without_assignments_renders_empty_state_without_zero_score(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create(['title' => 'Trabalho Sem Avaliadores']);

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $work]))
            ->assertOk()
            ->assertSee('Trabalho Sem Avaliadores')
            ->assertSee('Aguardando avaliação')
            ->assertSee('0/0')
            ->assertSee('Nenhum avaliador atribuído')
            ->assertDontSee('0,00');
    }

    public function test_work_from_another_symposium_returns_not_found(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create();
        $foreignWork = Work::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $foreignWork]))
            ->assertNotFound();
    }

    public function test_non_admin_and_guest_cannot_access_work_show(): void
    {
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create();

        $this->get(route('admin.symposia.works.show', [$symposium, $work]))
            ->assertRedirect(route('login'));

        $evaluator = User::factory()->evaluator()->create();

        $this->actingAs($evaluator)
            ->get(route('admin.symposia.works.show', [$symposium, $work]))
            ->assertForbidden();
    }

    public function test_route_uses_controller_and_tables_link_to_work_show(): void
    {
        $route = Route::getRoutes()->getByName('admin.symposia.works.show');

        $this->assertNotNull($route);
        $this->assertStringContainsString('WorkController@show', $route->getActionName());
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('active', $route->gatherMiddleware());
        $this->assertContains('role:admin', $route->gatherMiddleware());

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create(['title' => 'Trabalho Com Link']);
        $showUrl = route('admin.symposia.works.show', [$symposium, $work]);

        Livewire::actingAs($admin)
            ->test(WorkTable::class, ['symposium' => $symposium])
            ->assertSee($showUrl)
            ->assertSee('Detalhes');

        Livewire::actingAs($admin)
            ->test(RankingTable::class, ['symposium' => $symposium])
            ->assertSee($showUrl);
    }

    public function test_displays_self_assigned_badge_in_work_details_table_ranking_and_score_report(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $criterion = Criterion::factory()->for($symposium)->create([
            'name' => 'Domínio',
            'max_score' => '10.00',
            'display_order' => 1,
        ]);

        $selfAssignedWork = Work::factory()->for($symposium)->create([
            'code' => 'AA-01',
            'title' => 'Trabalho Com Auto-Atribuição',
        ]);
        $regularWork = Work::factory()->for($symposium)->create([
            'code' => 'AA-02',
            'title' => 'Trabalho Sem Auto-Atribuição',
        ]);

        $selfEvaluatorDone = User::factory()->evaluator()->create(['name' => 'Avaliador Espontâneo']);
        $selfEvaluatorPending = User::factory()->evaluator()->create(['name' => 'Avaliadora Espontânea Pendente']);
        $regularEvaluator = User::factory()->evaluator()->create(['name' => 'Avaliador Regular']);

        $selfAssignmentDone = Assignment::factory()->selfAssigned()->create([
            'work_id' => $selfAssignedWork->id,
            'evaluator_id' => $selfEvaluatorDone->id,
        ]);
        Assignment::factory()->selfAssigned()->create([
            'work_id' => $selfAssignedWork->id,
            'evaluator_id' => $selfEvaluatorPending->id,
        ]);
        $regularAssignment = Assignment::factory()->create([
            'work_id' => $regularWork->id,
            'evaluator_id' => $regularEvaluator->id,
        ]);

        $selfEvaluation = Evaluation::factory()->for($selfAssignmentDone)->create(['total_score' => '9.00']);
        EvaluationScore::factory()->create([
            'evaluation_id' => $selfEvaluation->id,
            'criterion_id' => $criterion->id,
            'score' => '9.00',
        ]);

        $regularEvaluation = Evaluation::factory()->for($regularAssignment)->create(['total_score' => '8.00']);
        EvaluationScore::factory()->create([
            'evaluation_id' => $regularEvaluation->id,
            'criterion_id' => $criterion->id,
            'score' => '8.00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $selfAssignedWork]))
            ->assertOk()
            ->assertSee('Avaliador Espontâneo')
            ->assertSee('Avaliadora Espontânea Pendente')
            ->assertSee('Auto-atribuído');

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $regularWork]))
            ->assertOk()
            ->assertSee('Avaliador Regular')
            ->assertDontSee('Auto-atribuído');

        Livewire::actingAs($admin)
            ->test(WorkTable::class, ['symposium' => $symposium])
            ->assertSee('2 auto-atribuídos');

        $extraSelfWork = Work::factory()->for($symposium)->create(['code' => 'AA-03', 'title' => 'Trabalho Com Um Auto-Atribuído']);
        Assignment::factory()->selfAssigned()->create([
            'work_id' => $extraSelfWork->id,
            'evaluator_id' => $regularEvaluator->id,
        ]);

        Livewire::actingAs($admin)
            ->test(WorkTable::class, ['symposium' => $symposium])
            ->assertSee('1 auto-atribuído')
            ->assertSee('2 auto-atribuídos');

        Livewire::actingAs($admin)
            ->test(RankingTable::class, ['symposium' => $symposium])
            ->call('toggle', $selfAssignedWork->id)
            ->assertSee('Avaliador Espontâneo')
            ->assertSee('Auto-atribuído');

        $this->actingAs($admin)
            ->get(route('admin.symposia.score-report', $symposium))
            ->assertOk()
            ->assertSee('Avaliador Espontâneo')
            ->assertSee('Auto-atribuído');
    }

    public function test_admin_can_add_and_remove_evaluators_from_work_show_page(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create(['title' => 'Trabalho Gerenciável']);

        $linkedPending = User::factory()->evaluator()->create(['name' => 'Avaliador Pendente']);
        $linkedEvaluated = User::factory()->evaluator()->create(['name' => 'Avaliador Concluído']);
        $unlinked = User::factory()->evaluator()->create(['name' => 'Avaliador Não Vinculado']);
        $symposium->evaluators()->attach([$linkedPending->id, $linkedEvaluated->id]);

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.show', [$symposium, $work]))
            ->assertOk()
            ->assertSeeLivewire(WorkEvaluatorsManager::class);

        Livewire::actingAs($admin)
            ->test(WorkEvaluatorsManager::class, ['symposium' => $symposium, 'work' => $work])
            ->assertSee('Avaliador Pendente')
            ->assertDontSee('Avaliador Não Vinculado')
            ->set('selectedEvaluatorId', (string) $linkedPending->id)
            ->call('addEvaluator')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.symposia.works.show', [$symposium, $work]));

        $this->assertDatabaseHas('assignments', [
            'work_id' => $work->id,
            'evaluator_id' => $linkedPending->id,
        ]);

        Livewire::actingAs($admin)
            ->test(WorkEvaluatorsManager::class, ['symposium' => $symposium, 'work' => $work])
            ->call('addEvaluator', $unlinked->id)
            ->assertHasErrors(['form']);

        $this->assertDatabaseMissing('assignments', [
            'work_id' => $work->id,
            'evaluator_id' => $unlinked->id,
        ]);

        Livewire::actingAs($admin)
            ->test(WorkEvaluatorsManager::class, ['symposium' => $symposium, 'work' => $work])
            ->call('removeEvaluator', $linkedPending->id)
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.symposia.works.show', [$symposium, $work]));

        $this->assertDatabaseMissing('assignments', [
            'work_id' => $work->id,
            'evaluator_id' => $linkedPending->id,
        ]);

        $evaluatedAssignment = Assignment::factory()->create([
            'work_id' => $work->id,
            'evaluator_id' => $linkedEvaluated->id,
        ]);
        Evaluation::factory()->for($evaluatedAssignment)->create(['total_score' => '8.50']);

        Livewire::actingAs($admin)
            ->test(WorkEvaluatorsManager::class, ['symposium' => $symposium, 'work' => $work])
            ->call('removeEvaluator', $linkedEvaluated->id)
            ->assertHasErrors(['form']);

        $this->assertDatabaseHas('assignments', ['id' => $evaluatedAssignment->id]);
        $this->assertDatabaseCount('evaluations', 1);

        $symposium->forceFill(['status' => SymposiumStatus::Closed])->save();

        Livewire::actingAs($admin)
            ->test(WorkEvaluatorsManager::class, ['symposium' => $symposium->fresh(), 'work' => $work])
            ->call('addEvaluator', $linkedPending->id)
            ->assertHasErrors(['form']);

        $this->assertDatabaseMissing('assignments', [
            'work_id' => $work->id,
            'evaluator_id' => $linkedPending->id,
        ]);
    }
}
