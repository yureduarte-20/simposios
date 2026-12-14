<?php

namespace Tests\Feature\Evaluator;

use App\Enums\SymposiumStatus;
use App\Enums\WorkTypePresentation;
use App\Livewire\Evaluator\EvaluationForm;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EvaluationFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_guest_is_redirected_to_login_with_intended_evaluation_url(): void
    {
        $work = Work::factory()->for(Symposium::factory()->active())->create();

        $this->get(route('evaluation.show', $work))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('evaluation.show', $work));
    }

    public function test_evaluator_can_submit_and_update_scores_without_duplicate_evaluation(): void
    {
        [$evaluator, $work, $criteria] = $this->activeScenario();

        $this->actingAs($evaluator)->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSeeLivewire(EvaluationForm::class)
            ->assertSee('inputmode="decimal"', false)
            ->assertSee('text-base', false);

        $component = Livewire::actingAs($evaluator)->test(EvaluationForm::class, ['work' => $work]);
        $component->set('scores.'.$criteria[0]->id, '1,50')
            ->set('scores.'.$criteria[1]->id, '7.00')
            ->set('comments', 'Boa apresentação')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('evaluator.works.index'));

        $this->assertSame('Avaliação registrada com sucesso! Nota: 8,50 / 10,00', session('success'));
        Livewire::actingAs($evaluator)->test(EvaluationForm::class, ['work' => $work])
            ->set('scores.'.$criteria[0]->id, '2,00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('evaluator.works.index'));

        $this->assertDatabaseCount('evaluations', 1);
        $this->assertDatabaseCount('evaluation_scores', 2);
        $this->assertSame('9.00', Evaluation::query()->firstOrFail()->total_score->toString());
    }

    public function test_score_above_criterion_maximum_is_rejected_without_persisting(): void
    {
        [$evaluator, $work, $criteria] = $this->activeScenario();

        Livewire::actingAs($evaluator)->test(EvaluationForm::class, ['work' => $work])
            ->set('scores.'.$criteria[0]->id, '2,50')
            ->set('scores.'.$criteria[1]->id, '5,00')
            ->call('save')
            ->assertHasErrors(['scores.'.$criteria[0]->id]);

        $this->assertDatabaseCount('evaluations', 0);
        $this->assertDatabaseCount('evaluation_scores', 0);
    }

    public function test_existing_evaluation_is_prefilled_and_closed_work_is_read_only(): void
    {
        [$evaluator, $work, $criteria, $assignment] = $this->activeScenario();
        $evaluation = Evaluation::factory()->create(['assignment_id' => $assignment->id, 'total_score' => '8.25']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criteria[0]->id, 'score' => '1.25']);
        EvaluationScore::factory()->create(['evaluation_id' => $evaluation->id, 'criterion_id' => $criteria[1]->id, 'score' => '7.00']);

        Livewire::actingAs($evaluator)->test(EvaluationForm::class, ['work' => $work])
            ->assertSet('scores.'.$criteria[0]->id, '1,25')
            ->assertSet('comments', $evaluation->comments ?? '');

        $work->symposium->forceFill(['status' => SymposiumStatus::Closed])->save();
        $this->actingAs($evaluator)->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSee('somente leitura')
            ->assertSee('Notas registradas')
            ->assertDontSee('Salvar avaliação');
    }

    public function test_draft_shows_notice_without_scoring_fields(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $work = Work::factory()->for($symposium)->create();
        Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        $this->actingAs($evaluator)->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSee('Este simpósio ainda não foi aberto para avaliações.')
            ->assertDontSee('Critérios de avaliação')
            ->assertDontSee('Salvar avaliação');
    }

    public function test_unassigned_and_admin_users_receive_forbidden_response_with_friendly_message(): void
    {
        $draftSymposium = Symposium::factory()->create();
        $closedSymposium = Symposium::factory()->closed()->create();
        $activeSymposium = Symposium::factory()->active()->create();
        $draftWork = Work::factory()->for($draftSymposium)->create();
        $closedWork = Work::factory()->for($closedSymposium)->create();
        $activeWork = Work::factory()->for($activeSymposium)->create();
        $evaluator = User::factory()->evaluator()->create();

        $draftSymposium->evaluators()->attach($evaluator->id);
        $closedSymposium->evaluators()->attach($evaluator->id);

        foreach ([$draftWork, $closedWork] as $work) {
            $this->actingAs($evaluator)->get(route('evaluation.show', $work))
                ->assertForbidden()
                ->assertSee('Este trabalho não está na sua lista de avaliação.')
                ->assertSee('Ir para Meus Trabalhos');
        }

        // Simpósio ativo não vinculado ao avaliador também retorna 403
        $this->actingAs($evaluator)->get(route('evaluation.show', $activeWork))
            ->assertForbidden()
            ->assertSee('Você não está vinculado a este simpósio.')
            ->assertSee('Ir para Meus Trabalhos');

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get(route('evaluation.show', $activeWork))->assertForbidden();
    }

    public function test_unassigned_evaluator_sees_confirmation_modal_instead_of_form_or_forbidden_on_active_symposium(): void
    {
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create([
            'title' => 'Manejo Florestal Sustentável',
            'code' => 'TRB-099',
            'type_presentation' => WorkTypePresentation::BANNER,
        ]);
        $evaluator = User::factory()->evaluator()->create();
        $symposium->evaluators()->attach($evaluator->id);

        $this->actingAs($evaluator)->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSee('Manejo Florestal Sustentável')
            ->assertSee(WorkTypePresentation::BANNER->label())
            ->assertSee($work->presenter_names)
            ->assertSee('Você não foi atribuído para avaliar este trabalho. Tem certeza que deseja continuar?')
            ->assertSee('Atenção: só escolha um trabalho no qual você não foi atribuído se o organizador autorizar.')
            ->assertSee('Cancelar / Meus Trabalhos')
            ->assertSee('OK, continuar')
            ->assertSee('disabled', false)
            ->assertSee(route('evaluation.self-assign', $work), false)
            ->assertDontSeeLivewire(EvaluationForm::class)
            ->assertDontSee('Critérios de avaliação');

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_confirming_self_assignment_creates_assignment_and_redirects_to_evaluation_form(): void
    {
        $symposium = Symposium::factory()->active()->create();
        Criterion::factory()->for($symposium)->create(['name' => 'Coerência', 'max_score' => '10.00', 'display_order' => 1]);
        $work = Work::factory()->for($symposium)->create(['title' => 'Pesquisa Aplicada']);
        $evaluator = User::factory()->evaluator()->create();
        $symposium->evaluators()->attach($evaluator->id);

        $this->actingAs($evaluator)
            ->post(route('evaluation.self-assign', $work))
            ->assertRedirect(route('evaluation.show', $work));

        $this->assertDatabaseHas('assignments', [
            'work_id' => $work->id,
            'evaluator_id' => $evaluator->id,
            'is_self_assigned' => true,
        ]);

        $this->actingAs($evaluator)->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSeeLivewire(EvaluationForm::class)
            ->assertSee('Critérios de avaliação')
            ->assertSee('Pesquisa Aplicada');
    }

    public function test_repeated_self_assignment_is_idempotent_without_duplicate_key_error(): void
    {
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create();
        $adminAssignedWork = Work::factory()->for($symposium)->create();
        $evaluator = User::factory()->evaluator()->create();
        $symposium->evaluators()->attach($evaluator->id);

        Assignment::create([
            'work_id' => $adminAssignedWork->id,
            'evaluator_id' => $evaluator->id,
            'is_self_assigned' => false,
        ]);

        $this->actingAs($evaluator)
            ->post(route('evaluation.self-assign', $work))
            ->assertRedirect(route('evaluation.show', $work));

        $this->actingAs($evaluator)
            ->post(route('evaluation.self-assign', $work))
            ->assertRedirect(route('evaluation.show', $work));

        $this->actingAs($evaluator)
            ->post(route('evaluation.self-assign', $adminAssignedWork))
            ->assertRedirect(route('evaluation.show', $adminAssignedWork));

        $this->assertDatabaseCount('assignments', 2);
        $this->assertTrue(Assignment::query()->where('work_id', $work->id)->firstOrFail()->is_self_assigned);
        $this->assertFalse(Assignment::query()->where('work_id', $adminAssignedWork->id)->firstOrFail()->is_self_assigned);
    }

    public function test_self_assignment_is_blocked_for_draft_closed_and_unlinked_symposia(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $draftSymposium = Symposium::factory()->create();
        $closedSymposium = Symposium::factory()->closed()->create();
        $unlinkedActiveSymposium = Symposium::factory()->active()->create();

        $draftSymposium->evaluators()->attach($evaluator->id);
        $closedSymposium->evaluators()->attach($evaluator->id);

        $draftWork = Work::factory()->for($draftSymposium)->create();
        $closedWork = Work::factory()->for($closedSymposium)->create();
        $unlinkedActiveWork = Work::factory()->for($unlinkedActiveSymposium)->create();

        $this->actingAs($evaluator)
            ->post(route('evaluation.self-assign', $draftWork))
            ->assertForbidden();

        $this->actingAs($evaluator)
            ->post(route('evaluation.self-assign', $closedWork))
            ->assertForbidden();

        $this->actingAs($evaluator)
            ->post(route('evaluation.self-assign', $unlinkedActiveWork))
            ->assertForbidden();

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_livewire_rechecks_view_authorization_after_assignment_is_removed(): void
    {
        [$evaluator, $work] = $this->activeScenario();
        $component = Livewire::actingAs($evaluator)->test(EvaluationForm::class, ['work' => $work]);
        Assignment::query()->where('work_id', $work->id)->where('evaluator_id', $evaluator->id)->delete();

        $component->call('save')->assertForbidden();
    }

    public function test_unknown_uuid_returns_not_found(): void
    {
        $evaluator = User::factory()->evaluator()->create();

        $this->actingAs($evaluator)->get('/avaliar/00000000-0000-4000-8000-000000000000')->assertNotFound();
    }

    /** @return array{User, Work, array<int, Criterion>, Assignment} */
    private function activeScenario(): array
    {
        $evaluator = User::factory()->evaluator()->create();
        $symposium = Symposium::factory()->active()->create();
        $first = Criterion::factory()->for($symposium)->create(['name' => 'Coerência', 'max_score' => '2.00', 'display_order' => 1]);
        $second = Criterion::factory()->for($symposium)->create(['name' => 'Conteúdo', 'max_score' => '8.00', 'display_order' => 2]);
        $work = Work::factory()->for($symposium)->create();
        $symposium->evaluators()->attach($evaluator->id);
        $assignment = Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        return [$evaluator, $work, [$first, $second], $assignment];
    }
}
