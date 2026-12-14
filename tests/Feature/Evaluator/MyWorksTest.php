<?php

namespace Tests\Feature\Evaluator;

use App\Actions\Evaluations\SubmitEvaluation;
use App\Enums\WorkTypePresentation;
use App\Livewire\Evaluator\MyWorks;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MyWorksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_lists_only_the_evaluators_linked_active_symposia_and_assigned_works_by_default(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $otherEvaluator = User::factory()->evaluator()->create();
        $activeLinked = Symposium::factory()->active()->create(['name' => 'Simpósio ativo', 'edition' => '2026']);
        $activeUnlinked = Symposium::factory()->active()->create(['name' => 'Simpósio não vinculado', 'edition' => '2026']);
        $draft = Symposium::factory()->create(['name' => 'Rascunho']);
        $closed = Symposium::factory()->closed()->create(['name' => 'Encerrado']);

        $activeLinked->evaluators()->attach($evaluator->id);
        $draft->evaluators()->attach($evaluator->id);
        $closed->evaluators()->attach($evaluator->id);

        $mine = Work::factory()->for($activeLinked)->create(['code' => 'AT-01', 'title' => 'Trabalho atribuído']);
        $other = Work::factory()->for($activeLinked)->create(['code' => 'OUT-01', 'title' => 'Trabalho de outra banca']);
        $unlinkedSymposiumWork = Work::factory()->for($activeUnlinked)->create(['code' => 'NV-01', 'title' => 'Trabalho de simpósio externo']);
        $draftWork = Work::factory()->for($draft)->create(['title' => 'Trabalho em rascunho']);
        $closedWork = Work::factory()->for($closed)->create(['title' => 'Trabalho encerrado']);

        Assignment::create(['work_id' => $mine->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $other->id, 'evaluator_id' => $otherEvaluator->id]);
        Assignment::create(['work_id' => $unlinkedSymposiumWork->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $draftWork->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $closedWork->id, 'evaluator_id' => $evaluator->id]);

        Livewire::actingAs($evaluator)->test(MyWorks::class)
            ->assertSet('tab', 'assigned')
            ->assertSee('Simpósio ativo')
            ->assertSee('Trabalho atribuído')
            ->assertSee('AT-01')
            ->assertSee('Pendente')
            ->assertDontSee('Trabalho de outra banca')
            ->assertDontSee('Trabalho de simpósio externo')
            ->assertDontSee('Simpósio não vinculado')
            ->assertDontSee('Trabalho em rascunho')
            ->assertDontSee('Trabalho encerrado')
            ->assertSee('0 de 1 trabalhos avaliados')
            ->call('setTab', 'unassigned')
            ->assertSee('Trabalho de outra banca')
            ->assertSee('Não atribuído')
            ->assertDontSee('Trabalho atribuído')
            ->assertDontSee('Trabalho de simpósio externo');
    }

    public function test_separates_assigned_and_unassigned_tabs_with_counts_and_search(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create(['name' => 'Evento de Ciências', 'edition' => '2026']);
        $symposium->evaluators()->attach($evaluator->id);
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00']);

        $assignedWork = Work::factory()->for($symposium)->create(['code' => 'BIO-10', 'title' => 'Pesquisa celular']);
        $unassignedWork = Work::factory()->for($symposium)->create(['code' => 'BIO-20', 'title' => 'Ecologia vegetal']);

        $assignment = Assignment::create(['work_id' => $assignedWork->id, 'evaluator_id' => $evaluator->id]);
        app(SubmitEvaluation::class)->handle($assignment, [$criterion->id => '9.25']);

        Livewire::actingAs($evaluator)->test(MyWorks::class)
            ->assertSee('Atribuídos a mim')
            ->assertSee('Não atribuídos')
            ->assertSee('Evento de Ciências')
            ->assertSee('Avaliado — Nota 9,25')
            ->assertSee('1 de 1 trabalhos avaliados')
            ->assertDontSee('Ecologia vegetal')
            ->call('setTab', 'unassigned')
            ->assertSee('Atenção: só escolha um trabalho no qual você não foi atribuído se o organizador autorizar.')
            ->assertSee('Ecologia vegetal')
            ->assertSee(route('evaluation.show', $unassignedWork), false)
            ->assertDontSee('Pesquisa celular')
            ->call('setTab', 'assigned')
            ->set('search', 'BIO-10')
            ->assertSee('Pesquisa celular')
            ->set('search', 'sem correspondência')
            ->assertSee('Nenhum trabalho encontrado')
            ->assertDontSee('Pesquisa celular');
    }

    public function test_displays_optional_location_and_schedule_and_allows_searching_by_location(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create(['name' => 'Simpósio Presencial', 'edition' => '2026']);
        $symposium->evaluators()->attach($evaluator->id);
        $withDetails = Work::factory()->for($symposium)->create([
            'code' => 'LOC-01',
            'title' => 'Trabalho com local',
            'location' => 'Auditório Central',
            'schedule' => '2026-12-10 14:00:00',
            'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL,
        ]);
        $withoutDetails = Work::factory()->for($symposium)->create([
            'code' => 'LOC-02',
            'title' => 'Trabalho sem local',
            'location' => null,
            'schedule' => null,
            'type_presentation' => null,
        ]);
        Assignment::create(['work_id' => $withDetails->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $withoutDetails->id, 'evaluator_id' => $evaluator->id]);

        Livewire::actingAs($evaluator)->test(MyWorks::class)
            ->assertSee(WorkTypePresentation::ORAL_PRESENCIAL->label())
            ->assertSee('Não informada')
            ->assertSee('Local: Auditório Central')
            ->assertSee('Horário: 10/12/2026 14:00')
            ->assertSee('Trabalho sem local')
            ->set('search', 'Auditório')
            ->assertSee('Trabalho com local')
            ->assertDontSee('Trabalho sem local');
    }

    public function test_orders_works_by_schedule_ascending_with_null_schedules_last(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($evaluator->id);

        $noSchedule = Work::factory()->for($symposium)->create([
            'code' => 'ORD-01',
            'title' => 'Trabalho Sem Horário',
            'schedule' => null,
        ]);
        $later = Work::factory()->for($symposium)->create([
            'code' => 'ORD-02',
            'title' => 'Trabalho Mais Tarde',
            'schedule' => '2026-12-11 16:00:00',
        ]);
        $earlier = Work::factory()->for($symposium)->create([
            'code' => 'ORD-03',
            'title' => 'Trabalho Mais Cedo',
            'schedule' => '2026-12-10 09:00:00',
        ]);

        Assignment::create(['work_id' => $noSchedule->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $later->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $earlier->id, 'evaluator_id' => $evaluator->id]);

        Livewire::actingAs($evaluator)->test(MyWorks::class)
            ->assertSeeInOrder([
                'Trabalho Mais Cedo',
                'Trabalho Mais Tarde',
                'Trabalho Sem Horário',
            ]);
    }

    public function test_displays_completed_evaluations_count_per_work_for_evaluators(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $otherEvaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach([$evaluator->id, $otherEvaluator->id]);
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00']);

        $zeroEvaluationsWork = Work::factory()->for($symposium)->create(['code' => 'CNT-00', 'title' => 'Sem Avaliações']);
        $oneEvaluationWork = Work::factory()->for($symposium)->create(['code' => 'CNT-01', 'title' => 'Com Uma Avaliação']);
        $twoEvaluationsWork = Work::factory()->for($symposium)->create(['code' => 'CNT-02', 'title' => 'Com Duas Avaliações']);

        Assignment::create(['work_id' => $zeroEvaluationsWork->id, 'evaluator_id' => $evaluator->id]);

        $oneMine = Assignment::create(['work_id' => $oneEvaluationWork->id, 'evaluator_id' => $otherEvaluator->id]);
        app(SubmitEvaluation::class)->handle($oneMine, [$criterion->id => '8.00']);

        $twoMine = Assignment::create(['work_id' => $twoEvaluationsWork->id, 'evaluator_id' => $evaluator->id]);
        $twoOther = Assignment::create(['work_id' => $twoEvaluationsWork->id, 'evaluator_id' => $otherEvaluator->id]);
        app(SubmitEvaluation::class)->handle($twoMine, [$criterion->id => '9.00']);
        app(SubmitEvaluation::class)->handle($twoOther, [$criterion->id => '7.50']);

        Livewire::actingAs($evaluator)->test(MyWorks::class)
            ->assertSee('0 avaliações realizadas')
            ->assertSee('2 avaliações realizadas')
            ->call('setTab', 'unassigned')
            ->assertSee('1 avaliação realizada');
    }

    public function test_shows_empty_states_for_unlinked_evaluator_and_for_linked_evaluator_without_assignments(): void
    {
        $unlinkedEvaluator = User::factory()->evaluator()->create();

        Livewire::actingAs($unlinkedEvaluator)->test(MyWorks::class)
            ->assertSee('Nenhum simpósio ativo vinculado')
            ->assertSee('Você ainda não está vinculado a nenhum simpósio ativo');

        $linkedEvaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($linkedEvaluator->id);
        Work::factory()->for($symposium)->create(['title' => 'Trabalho disponível para auto-atribuição']);

        Livewire::actingAs($linkedEvaluator)->test(MyWorks::class)
            ->assertSee('Nenhum trabalho foi atribuído a você ainda')
            ->call('setTab', 'unassigned')
            ->assertSee('Trabalho disponível para auto-atribuição');
    }

    public function test_query_count_does_not_grow_with_number_of_works_and_assignments(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($evaluator->id);

        foreach (range(1, 5) as $number) {
            $work = Work::factory()->for($symposium)->create(['code' => 'A-'.$number]);
            if ($number % 2 === 1) {
                Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
            }
        }
        $smallCount = $this->countQueriesFor($evaluator);

        foreach (range(6, 50) as $number) {
            $work = Work::factory()->for($symposium)->create(['code' => 'A-'.$number]);
            if ($number % 2 === 1) {
                Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
            }
        }
        $largeCount = $this->countQueriesFor($evaluator);

        $this->assertSame($smallCount, $largeCount);
    }

    private function countQueriesFor(User $evaluator): int
    {
        $count = 0;
        DB::listen(function (QueryExecuted $query) use (&$count): void {
            if (str_contains($query->sql, 'assignments') || str_contains($query->sql, 'works') || str_contains($query->sql, 'presenters') || str_contains($query->sql, 'evaluations') || str_contains($query->sql, 'symposia') || str_contains($query->sql, 'symposium_evaluator')) {
                $count++;
            }
        });

        Livewire::actingAs($evaluator)->test(MyWorks::class);

        return $count;
    }
}
