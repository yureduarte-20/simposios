<?php

namespace Tests\Feature\EndToEnd;

use App\Enums\SymposiumStatus;
use App\Livewire\Admin\Assignments\AssignmentManager;
use App\Livewire\Admin\Criteria\CriteriaManager;
use App\Livewire\Admin\Evaluators\EvaluatorForm;
use App\Livewire\Admin\Results\RankingTable;
use App\Livewire\Admin\Symposia\StatusActions;
use App\Livewire\Admin\Symposia\SymposiumEvaluatorsManager;
use App\Livewire\Admin\Symposia\SymposiumForm;
use App\Livewire\Admin\Works\WorkForm;
use App\Livewire\Auth\LoginForm;
use App\Livewire\Evaluator\EvaluationForm;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SymposiumLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
        $this->admin = User::factory()->create(['name' => 'Admin E2E']);
        $this->admin->assignRole('admin');
    }

    public function test_full_symposium_lifecycle_from_configuration_to_read_only_ranking(): void
    {
        Livewire::actingAs($this->admin)->test(SymposiumForm::class)
            ->set('name', 'Ciclo E2E')
            ->set('edition', '2026')
            ->set('start_date', '2026-10-15')
            ->set('end_date', '2026-10-17')
            ->call('save')
            ->assertHasNoErrors();
        $symposium = Symposium::query()->where('name', 'Ciclo E2E')->firstOrFail();
        Livewire::actingAs($this->admin)->test(CriteriaManager::class, ['symposium' => $symposium])
            ->set('name', 'Coerência')->set('max_score', '2.00')->call('save')->assertHasNoErrors()
            ->set('name', 'Domínio no Assunto')->set('max_score', '3.00')->call('save')->assertHasNoErrors()
            ->set('name', 'Metodologia')->set('max_score', '3.00')->call('save')->assertHasNoErrors()
            ->set('name', 'Apresentação Visual')->set('max_score', '2.00')->call('save')->assertHasNoErrors();
        $criteria = $symposium->criteria()->get();

        Livewire::actingAs($this->admin)->test(StatusActions::class, ['symposium' => $symposium])
            ->call('change', SymposiumStatus::Active->value)
            ->assertHasNoErrors();
        $this->assertSame(SymposiumStatus::Active, $symposium->fresh()->status);

        Livewire::actingAs($this->admin)->test(WorkForm::class, ['symposium' => $symposium])
            ->call('openThematicAreaModal')
            ->set('thematicAreaName', 'Engenharia')
            ->call('createThematicArea')
            ->assertSet('thematicAreaModalOpen', false)
            ->set('code', 'E2E-001')
            ->set('title', 'Trabalho de validação ponta a ponta')
            ->set('presenters.0.name', 'Apresentadora E2E')
            ->set('presenters.0.email', 'apresentadora@e2e.local')
            ->set('presenters.0.institution', 'UFOPA')
            ->set('presenters.0.is_main', true)
            ->call('save')
            ->assertHasNoErrors();
        $work = Work::query()->where('symposium_id', $symposium->id)->where('code', 'E2E-001')->firstOrFail();

        Livewire::actingAs($this->admin)->test(EvaluatorForm::class)
            ->set('name', 'Avaliador E2E')
            ->set('email', 'avaliador.e2e@simposio.local')
            ->set('password', 'segredo-e2e')
            ->set('password_confirmation', 'segredo-e2e')
            ->call('save')
            ->assertHasNoErrors();
        $evaluator = User::query()->where('email', 'avaliador.e2e@simposio.local')->firstOrFail();
        $this->assertTrue($evaluator->hasRole('evaluator'));

        Livewire::actingAs($this->admin)->test(SymposiumEvaluatorsManager::class, ['symposium' => $symposium])
            ->call('addEvaluator', $evaluator->id)
            ->assertHasNoErrors();
        $this->assertTrue($symposium->fresh()->hasEvaluator($evaluator));

        Livewire::actingAs($this->admin)->test(AssignmentManager::class, ['symposium' => $symposium])
            ->set('mode', 'evaluator')
            ->set('evaluatorId', $evaluator->id)
            ->set('selectedWorkIds', [(string) $work->id])
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('assignments', ['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        auth()->logout();
        $evaluationUrl = route('evaluation.show', $work);
        $this->get($evaluationUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $evaluationUrl);
        Livewire::test(LoginForm::class)
            ->set('email', 'avaliador.e2e@simposio.local')
            ->set('password', 'segredo-e2e')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect($evaluationUrl);
        $this->assertAuthenticatedAs($evaluator);

        Livewire::actingAs($evaluator)->test(EvaluationForm::class, ['work' => $work])
            ->set('scores', array_combine($criteria->modelKeys(), ['1.50', '2.50', '2.50', '1.50']))
            ->set('comments', 'Fluxo E2E validado.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('evaluator.works.index'))
            ->assertSessionHas('success', 'Avaliação registrada com sucesso! Nota: 8,00 / 10,00');
        $this->assertSame(1, Evaluation::query()->count());
        $this->actingAs($evaluator)->get(route('evaluator.works.index'))
            ->assertOk()
            ->assertSee('Trabalho de validação ponta a ponta');

        auth()->logout();
        $this->actingAs($this->admin)->get(route('admin.symposia.ranking', $symposium))->assertOk();
        Livewire::actingAs($this->admin)->test(RankingTable::class, ['symposium' => $symposium])
            ->assertSee('Trabalho de validação ponta a ponta')
            ->assertSee('8,00')
            ->call('toggle', $work->id)
            ->assertSee('Fluxo E2E validado.');

        Livewire::actingAs($this->admin)->test(StatusActions::class, ['symposium' => $symposium])
            ->call('change', SymposiumStatus::Closed->value)
            ->assertHasNoErrors();
        $this->assertSame(SymposiumStatus::Closed, $symposium->fresh()->status);
        $this->actingAs($evaluator)->get($evaluationUrl)
            ->assertOk()
            ->assertSee('somente leitura')
            ->assertDontSee('Salvar avaliação');
    }
}
