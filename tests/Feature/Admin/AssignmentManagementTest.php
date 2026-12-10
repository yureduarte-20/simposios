<?php

namespace Tests\Feature\Admin;

use App\Actions\Assignments\SyncAssignments;
use App\Livewire\Admin\Assignments\AssignmentManager;
use App\Models\Assignment;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AssignmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_syncs_both_directions_and_rejects_out_of_symposium_work(): void
    {
        $symposium = Symposium::factory()->create();
        $evaluator = User::factory()->evaluator()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $first = Work::factory()->for($symposium)->create();
        $second = Work::factory()->for($symposium)->create();
        $foreign = Work::factory()->create();
        $sync = app(SyncAssignments::class);

        $sync->forEvaluator($symposium, $evaluator, [$first->id, $second->id]);
        $this->assertDatabaseCount('assignments', 2);
        $sync->forEvaluator($symposium, $evaluator, [$first->id]);
        $this->assertDatabaseCount('assignments', 1);
        $sync->forWork($second, [$evaluator->id]);
        $this->assertDatabaseHas('assignments', ['work_id' => $second->id, 'evaluator_id' => $evaluator->id]);

        try {
            $sync->forEvaluator($symposium, $evaluator, [$foreign->id]);
            $this->fail('Trabalho de outro simpósio deve ser rejeitado.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('workIds', $exception->errors());
        }
    }

    public function test_removing_evaluated_assignment_rolls_back_entire_sync(): void
    {
        $symposium = Symposium::factory()->create();
        $evaluator = User::factory()->evaluator()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $retained = Work::factory()->for($symposium)->create();
        $evaluated = Work::factory()->for($symposium)->create();
        $other = Work::factory()->for($symposium)->create();
        $assignment = Assignment::factory()->create(['work_id' => $evaluated->id, 'evaluator_id' => $evaluator->id]);
        Evaluation::factory()->for($assignment)->create();

        try {
            app(SyncAssignments::class)->forEvaluator($symposium, $evaluator, [$retained->id]);
            $this->fail('A remoção de avaliação registrada deve ser bloqueada.');
        } catch (ValidationException $exception) {
            $this->assertSame("Não é possível remover {$evaluator->name} de {$evaluated->title}: a avaliação já foi registrada.", $exception->errors()['form'][0]);
        }
        $this->assertDatabaseHas('assignments', ['work_id' => $evaluated->id, 'evaluator_id' => $evaluator->id]);
        $this->assertDatabaseMissing('assignments', ['work_id' => $retained->id, 'evaluator_id' => $evaluator->id]);
    }

    public function test_rejects_inactive_and_non_evaluator_accounts_for_new_assignments(): void
    {
        $symposium = Symposium::factory()->create();
        $work = Work::factory()->for($symposium)->create();
        $inactive = User::factory()->evaluator()->inactive()->create();
        $symposium->evaluators()->attach($inactive->id);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        foreach ([$inactive, $admin] as $user) {
            try {
                app(SyncAssignments::class)->forWork($work, [$user->id]);
                $this->fail('Apenas avaliadores ativos podem ser atribuídos.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('evaluatorIds', $exception->errors());
            }
        }
        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_assignment_manager_lists_only_symposium_linked_evaluators_and_sync_rejects_unlinked(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $work = Work::factory()->for($symposium)->create();

        $linked = User::factory()->evaluator()->create(['name' => 'Avaliador Vinculado']);
        $unlinked = User::factory()->evaluator()->create(['name' => 'Avaliador Externo']);
        $symposium->evaluators()->attach($linked->id);

        Livewire::actingAs($admin)->test(AssignmentManager::class, ['symposium' => $symposium])
            ->assertSee('Avaliador Vinculado')
            ->assertDontSee('Avaliador Externo')
            ->set('mode', 'work')
            ->set('workId', $work->id)
            ->assertSee('Avaliador Vinculado')
            ->assertDontSee('Avaliador Externo');

        $sync = app(SyncAssignments::class);

        try {
            $sync->forEvaluator($symposium, $unlinked, [$work->id]);
            $this->fail('Avaliador não vinculado ao simpósio deve ser rejeitado em forEvaluator.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('evaluator', $exception->errors());
        }

        try {
            $sync->forWork($work, [$unlinked->id]);
            $this->fail('Avaliador não vinculado ao simpósio deve ser rejeitado em forWork.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('evaluatorIds', $exception->errors());
        }

        $this->assertDatabaseCount('assignments', 0);
        $this->assertDatabaseMissing('symposium_evaluator', [
            'symposium_id' => $symposium->id,
            'user_id' => $unlinked->id,
        ]);
    }
}
