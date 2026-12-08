<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Results\ScoreReport;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ScoreReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_admin_report_prints_all_authors_evaluator_scores_and_final_score(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create(['name' => 'Simpósio de Tecnologia', 'edition' => '2026']);
        $criterionA = Criterion::factory()->for($symposium)->create(['name' => 'Metodologia', 'max_score' => '5.00', 'display_order' => 1]);
        $criterionB = Criterion::factory()->for($symposium)->create(['name' => 'Resultados', 'max_score' => '5.00', 'display_order' => 2]);
        $work = Work::factory()->for($symposium)->create(['code' => 'TEC-01', 'title' => 'Avaliação de Sistemas']);
        Presenter::factory()->main()->for($work)->create(['name' => 'Ana Pesquisadora']);
        Presenter::factory()->for($work)->create(['name' => 'Bruno Coautor']);
        Presenter::factory()->for($work)->create(['name' => 'Carla Coautora']);
        $evaluators = [
            User::factory()->evaluator()->create(['name' => 'Diana Avaliadora']),
            User::factory()->evaluator()->create(['name' => 'Eduardo Avaliador']),
        ];

        foreach ([['7.00', '4.00', '3.00', 'Comentário de Diana'], ['9.00', '5.00', '4.00', 'Comentário de Eduardo']] as $index => [$total, $scoreA, $scoreB, $comment]) {
            $assignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluators[$index]->id]);
            $evaluation = Evaluation::factory()->for($assignment)->create(['total_score' => $total, 'comments' => $comment]);
            EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criterionA->id, 'score' => $scoreA]);
            EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criterionB->id, 'score' => $scoreB]);
        }

        $pending = Work::factory()->for($symposium)->create(['code' => 'TEC-02', 'title' => 'Pesquisa aguardando']);
        Assignment::factory()->create(['work_id' => $pending->id]);

        $this->actingAs($admin)->get(route('admin.symposia.score-report', $symposium))
            ->assertOk()
            ->assertSee('Simpósio de Tecnologia')
            ->assertSee('Relatório de notas')
            ->assertSee('window.print()', false)
            ->assertSee('print:hidden')
            ->assertSee('break-inside-avoid')
            ->assertSee('A4')
            ->assertSee('Ana Pesquisadora, Bruno Coautor, Carla Coautora')
            ->assertSee('Diana Avaliadora')
            ->assertSee('Eduardo Avaliador')
            ->assertSee('Metodologia')
            ->assertSee('Resultados')
            ->assertSee('Comentário de Diana')
            ->assertSee('Comentário de Eduardo')
            ->assertSee('9,00')
            ->assertSee('8,00')
            ->assertSee('Pesquisa aguardando')
            ->assertSee('Aguardando avaliação')
            ->assertDontSee('0,00');

        $this->assertDatabaseHas('works', ['id' => $work->id, 'symposium_id' => $symposium->id]);
    }

    public function test_report_is_admin_only_and_only_includes_works_from_its_symposium(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $first = Symposium::factory()->create();
        $second = Symposium::factory()->create();
        Work::factory()->for($first)->create(['title' => 'Trabalho local']);
        Work::factory()->for($second)->create(['title' => 'Trabalho externo']);

        $this->actingAs($admin)->get(route('admin.symposia.score-report', $first))
            ->assertOk()
            ->assertSee('Trabalho local')
            ->assertDontSee('Trabalho externo');

        $evaluator = User::factory()->evaluator()->create();
        $this->actingAs($evaluator)->get(route('admin.symposia.score-report', $first))->assertForbidden();
    }

    public function test_score_report_component_uses_consolidated_service_values(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create();
        $firstWork = Work::factory()->for($symposium)->create(['title' => 'Com nota']);
        Work::factory()->for($symposium)->create(['title' => 'Sem nota']);
        $evaluator = User::factory()->evaluator()->create(['name' => 'Avaliador Relatório']);
        $assignment = Assignment::factory()->create(['work_id' => $firstWork->id, 'evaluator_id' => $evaluator->id]);
        Evaluation::factory()->for($assignment)->create(['total_score' => '6.25']);

        Livewire::actingAs($admin)->test(ScoreReport::class, ['symposium' => $symposium])
            ->assertSeeInOrder(['Com nota', '6,25', 'Sem nota', 'Aguardando avaliação']);
    }
}
