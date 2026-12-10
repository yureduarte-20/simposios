<?php

namespace Tests\Feature\Policies;

use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EvaluationPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_assigned_active_evaluator_can_view_any_status_and_submit_only_when_active(): void
    {
        $evaluator = User::factory()->create();
        $evaluator->assignRole('evaluator');

        $draftSymposium = Symposium::factory()->create();
        $activeSymposium = Symposium::factory()->active()->create();
        $closedSymposium = Symposium::factory()->closed()->create();

        $draftSymposium->evaluators()->attach($evaluator->id);
        $activeSymposium->evaluators()->attach($evaluator->id);
        $closedSymposium->evaluators()->attach($evaluator->id);

        $draftWork = Work::factory()->for($draftSymposium)->create();
        $activeWork = Work::factory()->for($activeSymposium)->create();
        $closedWork = Work::factory()->for($closedSymposium)->create();

        Assignment::create(['work_id' => $draftWork->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $activeWork->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $closedWork->id, 'evaluator_id' => $evaluator->id]);

        $this->assertTrue(Gate::forUser($evaluator)->allows('evaluation.view', $draftWork));
        $this->assertTrue(Gate::forUser($evaluator)->allows('evaluation.view', $activeWork));
        $this->assertTrue(Gate::forUser($evaluator)->allows('evaluation.view', $closedWork));

        $this->assertTrue(Gate::forUser($evaluator)->allows('evaluation.submit', $activeWork));

        $draftSubmit = Gate::forUser($evaluator)->inspect('evaluation.submit', $draftWork);
        $this->assertTrue($draftSubmit->denied());
        $this->assertSame('Este simpósio ainda não foi aberto para avaliações.', $draftSubmit->message());

        $closedSubmit = Gate::forUser($evaluator)->inspect('evaluation.submit', $closedWork);
        $this->assertTrue($closedSubmit->denied());
        $this->assertSame('Este simpósio está encerrado e não aceita alterações.', $closedSubmit->message());
    }

    public function test_unassigned_evaluator_is_denied_view_and_submit_with_friendly_message(): void
    {
        $evaluator = User::factory()->create();
        $evaluator->assignRole('evaluator');

        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $work = Work::factory()->for($symposium)->create();

        $viewResponse = Gate::forUser($evaluator)->inspect('evaluation.view', $work);
        $submitResponse = Gate::forUser($evaluator)->inspect('evaluation.submit', $work);

        $this->assertTrue($viewResponse->denied());
        $this->assertSame('Este trabalho não está na sua lista de avaliação.', $viewResponse->message());

        $this->assertTrue($submitResponse->denied());
        $this->assertSame('Este trabalho não está na sua lista de avaliação.', $submitResponse->message());
    }

    public function test_inactive_evaluator_and_admin_only_user_are_denied(): void
    {
        $work = Work::factory()->for(Symposium::factory()->active())->create();

        $inactiveEvaluator = User::factory()->inactive()->create();
        $inactiveEvaluator->assignRole('evaluator');
        Assignment::create(['work_id' => $work->id, 'evaluator_id' => $inactiveEvaluator->id]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Assignment::create(['work_id' => $work->id, 'evaluator_id' => $admin->id]);

        foreach ([$inactiveEvaluator, $admin] as $user) {
            $view = Gate::forUser($user)->inspect('evaluation.view', $work);
            $submit = Gate::forUser($user)->inspect('evaluation.submit', $work);

            $this->assertTrue($view->denied());
            $this->assertSame('Este trabalho não está na sua lista de avaliação.', $view->message());
            $this->assertTrue($submit->denied());
            $this->assertSame('Este trabalho não está na sua lista de avaliação.', $submit->message());
        }
    }

    public function test_self_assign_policy_allows_only_linked_active_evaluators_on_active_symposia(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $inactiveEvaluator = User::factory()->inactive()->evaluator()->create();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $draftSymposium = Symposium::factory()->create();
        $activeSymposium = Symposium::factory()->active()->create();
        $closedSymposium = Symposium::factory()->closed()->create();
        $unlinkedSymposium = Symposium::factory()->active()->create();

        $draftSymposium->evaluators()->attach($evaluator->id);
        $activeSymposium->evaluators()->attach([$evaluator->id, $inactiveEvaluator->id, $admin->id]);
        $closedSymposium->evaluators()->attach($evaluator->id);

        $draftWork = Work::factory()->for($draftSymposium)->create();
        $activeWork = Work::factory()->for($activeSymposium)->create();
        $closedWork = Work::factory()->for($closedSymposium)->create();
        $unlinkedWork = Work::factory()->for($unlinkedSymposium)->create();

        $this->assertTrue(Gate::forUser($evaluator)->allows('evaluation.self-assign', $activeWork));
        $this->assertTrue(Gate::forUser($evaluator)->denies('evaluation.self-assign', $unlinkedWork));
        $this->assertTrue(Gate::forUser($evaluator)->denies('evaluation.self-assign', $draftWork));
        $this->assertTrue(Gate::forUser($evaluator)->denies('evaluation.self-assign', $closedWork));
        $this->assertTrue(Gate::forUser($inactiveEvaluator)->denies('evaluation.self-assign', $activeWork));
        $this->assertTrue(Gate::forUser($admin)->denies('evaluation.self-assign', $activeWork));
    }
}
