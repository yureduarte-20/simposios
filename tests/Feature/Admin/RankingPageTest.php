<?php

namespace Tests\Feature\Admin;

use App\Enums\SymposiumStatus;
use App\Enums\WorkTypePresentation;
use App\Livewire\Admin\Results\AbsentWorksTable;
use App\Livewire\Admin\Results\EvaluatorProgressTable;
use App\Livewire\Admin\Results\ProgressCards;
use App\Livewire\Admin\Results\RankingTable;
use App\Livewire\Admin\Results\WorkDistributionCharts;
use App\Livewire\Admin\Symposia\StatusActions;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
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

class RankingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_ranking_displays_service_summary_null_scores_and_expandable_evaluator_details(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create(['name' => 'Simpósio de Resultados', 'edition' => '2026']);
        $criterion = Criterion::factory()->for($symposium)->create(['name' => 'Metodologia', 'max_score' => '10.00']);
        $area = ThematicArea::create([
            'symposium_id' => $symposium->id,
            'name' => 'Ciências Florestais',
            'normalized_name' => 'ciências florestais',
        ]);
        $work = Work::factory()->for($symposium)->create([
            'code' => 'TRB-001',
            'title' => 'Estudo de Campo',
            'thematic_area_id' => $area->id,
            'location' => 'Bloco A',
        ]);
        $pendingWork = Work::factory()->for($symposium)->create([
            'code' => 'TRB-002',
            'title' => 'Trabalho Pendente',
            'thematic_area_id' => null,
            'location' => null,
        ]);
        $firstEvaluator = User::factory()->evaluator()->create(['name' => 'Avaliadora Um']);
        $secondEvaluator = User::factory()->evaluator()->create(['name' => 'Avaliador Dois']);
        $firstAssignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $firstEvaluator->id]);
        $secondAssignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $secondEvaluator->id]);
        Assignment::factory()->create(['work_id' => $pendingWork->id, 'evaluator_id' => $secondEvaluator->id]);
        $firstEvaluation = Evaluation::factory()->for($firstAssignment)->create(['total_score' => '7.00', 'comments' => 'Apresentação clara.']);
        EvaluationScore::factory()->create(['evaluation_id' => $firstEvaluation->id, 'criterion_id' => $criterion->id, 'score' => '7.00']);
        $secondEvaluation = Evaluation::factory()->for($secondAssignment)->create(['total_score' => '8.00', 'comments' => 'Método bem definido.']);
        EvaluationScore::factory()->create(['evaluation_id' => $secondEvaluation->id, 'criterion_id' => $criterion->id, 'score' => '8.00']);

        $this->actingAs($admin)->get(route('admin.symposia.ranking', $symposium))
            ->assertOk()
            ->assertSee('Simpósio de Resultados')
            ->assertSee('print:hidden')
            ->assertSee('Exportar XLSX')
            ->assertSee(route('admin.symposia.ranking.export', $symposium))
            ->assertSee('Imprimir ranking')
            ->assertSeeLivewire(ProgressCards::class)
            ->assertSeeLivewire(WorkDistributionCharts::class)
            ->assertSeeLivewire(EvaluatorProgressTable::class)
            ->assertSeeLivewire(RankingTable::class)
            ->assertSeeLivewire(AbsentWorksTable::class)
            ->assertSeeLivewire(StatusActions::class);

        Livewire::actingAs($admin)->test(WorkDistributionCharts::class, ['symposium' => $symposium])
            ->assertSee('Trabalhos por área temática')
            ->assertSee('Trabalhos por local')
            ->assertViewHas('thematicAreaChart', [
                'labels' => ['Ciências Florestais', 'Sem área temática'],
                'series' => [1, 1],
                'total' => 2,
            ])
            ->assertViewHas('locationChart', [
                'labels' => ['Bloco A', 'Sem local definido'],
                'series' => [1, 1],
                'total' => 2,
            ]);

        Livewire::actingAs($admin)->test(ProgressCards::class, ['symposium' => $symposium])
            ->assertSee('Trabalhos avaliados')
            ->assertSee('Sem avaliador pendente')
            ->assertSee('Trabalhos pendentes')
            ->assertSee('Com avaliador pendente')
            ->assertSee('2')
            ->assertSee('3')
            ->assertSee('2')
            ->assertSee('1')
            ->assertSee('66%');

        Livewire::actingAs($admin)->test(EvaluatorProgressTable::class, ['symposium' => $symposium])
            ->assertSee('Avaliadora Um')
            ->assertSee('Avaliador Dois')
            ->assertSee('Concluídos')
            ->assertSee('Pendentes');

        Livewire::actingAs($admin)->test(RankingTable::class, ['symposium' => $symposium])
            ->assertSeeInOrder(['Estudo de Campo', '7,50', 'Trabalho Pendente', 'Aguardando avaliação'])
            ->assertDontSee('0,00')
            ->call('toggle', $work->id)
            ->assertSee('Avaliadora Um')
            ->assertSee('Avaliador Dois')
            ->assertSee('Metodologia')
            ->assertSee('Apresentação clara.')
            ->assertSee('Método bem definido.')
            ->call('toggle', $work->id)
            ->assertDontSee('Detalhamento das avaliações');

    }

    public function test_ranking_status_action_closes_symposium_and_evaluator_is_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();

        Livewire::actingAs($admin)
            ->test(StatusActions::class, ['symposium' => $symposium])
            ->call('change', SymposiumStatus::Closed->value)
            ->assertHasNoErrors();
        $this->assertSame(SymposiumStatus::Closed, $symposium->fresh()->status);

        $evaluator = User::factory()->evaluator()->create();
        $this->actingAs($evaluator)->get(route('admin.symposia.ranking', $symposium))->assertForbidden();
        $this->actingAs($evaluator)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_ranking_toggle_cannot_expand_a_work_from_another_symposium(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create();
        $foreignWork = Work::factory()->create();

        Livewire::actingAs($admin)
            ->test(RankingTable::class, ['symposium' => $symposium])
            ->call('toggle', $foreignWork->id)
            ->assertNotFound();
    }

    public function test_ranking_route_uses_controller_and_symposium_tabs_link_to_it(): void
    {
        $route = Route::getRoutes()->getByName('admin.symposia.ranking');

        $this->assertNotNull($route);
        $this->assertStringContainsString('RankingController', $route->getActionName());
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('active', $route->gatherMiddleware());
        $this->assertContains('role:admin', $route->gatherMiddleware());

        $exportRoute = Route::getRoutes()->getByName('admin.symposia.ranking.export');

        $this->assertNotNull($exportRoute);
        $this->assertStringContainsString('RankingController@export', $exportRoute->getActionName());
        $this->assertContains('auth', $exportRoute->gatherMiddleware());
        $this->assertContains('active', $exportRoute->gatherMiddleware());
        $this->assertContains('role:admin', $exportRoute->gatherMiddleware());
    }

    public function test_distribution_charts_render_empty_state_when_symposium_has_no_works(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create();

        Livewire::actingAs($admin)->test(WorkDistributionCharts::class, ['symposium' => $symposium])
            ->assertSee('Nenhum trabalho cadastrado neste simpósio.');
    }

    public function test_ranking_page_groups_works_by_presentation_type_and_restarts_positions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00']);
        $evaluator = User::factory()->evaluator()->create();

        $oralTop = Work::factory()->for($symposium)->create(['code' => 'O-1', 'title' => 'Oral Nota Alta', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);
        $bannerTop = Work::factory()->for($symposium)->create(['code' => 'B-1', 'title' => 'Banner Nota Alta', 'type_presentation' => WorkTypePresentation::BANNER]);
        $nullWork = Work::factory()->for($symposium)->create(['code' => 'S-1', 'title' => 'Trabalho Sem Modalidade', 'type_presentation' => null]);
        $absentWork = Work::factory()->for($symposium)->absent()->create(['code' => 'A-1', 'title' => 'Trabalho Ausente', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);

        foreach ([[$oralTop, '9.50'], [$bannerTop, '8.00'], [$nullWork, '7.00'], [$absentWork, '10.00']] as [$work, $score]) {
            $assignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
            $evaluation = Evaluation::factory()->for($assignment)->create(['total_score' => $score]);
            EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criterion->id, 'score' => $score]);
        }

        Livewire::actingAs($admin)->test(RankingTable::class, ['symposium' => $symposium])
            ->assertSeeInOrder([
                WorkTypePresentation::ORAL_PRESENCIAL->label(),
                '1º',
                'Oral Nota Alta',
                WorkTypePresentation::BANNER->label(),
                '1º',
                'Banner Nota Alta',
                'Sem modalidade informada',
                '1º',
                'Trabalho Sem Modalidade',
            ])
            ->assertDontSee('Trabalho Ausente');

        Livewire::actingAs($admin)->test(AbsentWorksTable::class, ['symposium' => $symposium])
            ->assertSee('Trabalhos ausentes')
            ->assertSee('1 ausente')
            ->assertSee('A-1')
            ->assertSee('Trabalho Ausente')
            ->assertSee(WorkTypePresentation::ORAL_PRESENCIAL->label())
            ->assertSee(route('admin.symposia.works.show', [$symposium, $absentWork]), false);
    }

    public function test_ranking_uses_dense_positions_and_marks_tied_works(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00']);
        $evaluator = User::factory()->evaluator()->create();

        $tiedA = Work::factory()->for($symposium)->create(['code' => 'E-1', 'title' => 'Empatado Alpha', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);
        $tiedB = Work::factory()->for($symposium)->create(['code' => 'E-2', 'title' => 'Empatado Beta', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);
        $tiedC = Work::factory()->for($symposium)->create(['code' => 'E-3', 'title' => 'Empatado Gama', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);
        $second = Work::factory()->for($symposium)->create(['code' => 'S-1', 'title' => 'Segundo Lugar Real', 'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL]);

        foreach ([[$tiedA, '9.50'], [$tiedB, '9.50'], [$tiedC, '9.50'], [$second, '9.00']] as [$work, $score]) {
            $assignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
            $evaluation = Evaluation::factory()->for($assignment)->create(['total_score' => $score]);
            EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criterion->id, 'score' => $score]);
        }

        Livewire::actingAs($admin)->test(RankingTable::class, ['symposium' => $symposium])
            ->assertSeeInOrder([
                '1º',
                'Empate',
                'Empatado Alpha',
                '1º',
                'Empate',
                'Empatado Beta',
                '1º',
                'Empate',
                'Empatado Gama',
                '2º',
                'Segundo Lugar Real',
            ])
            ->assertDontSee('4º');
    }
}
