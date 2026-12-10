<?php

namespace Tests\Feature\Domain;

use App\Models\Assignment;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AssignmentModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_duplicate_assignment_for_same_work_and_evaluator_is_rejected(): void
    {
        $work = Work::factory()->create();
        $evaluator = User::factory()->create();
        $evaluator->assignRole('evaluator');

        Assignment::create([
            'work_id' => $work->id,
            'evaluator_id' => $evaluator->id,
        ]);

        $this->expectException(QueryException::class);

        Assignment::create([
            'work_id' => $work->id,
            'evaluator_id' => $evaluator->id,
        ]);
    }

    public function test_work_and_user_relations_scope_and_exists_helper(): void
    {
        $workA = Work::factory()->create();
        $workB = Work::factory()->create();

        $evaluatorA = User::factory()->create();
        $evaluatorA->assignRole('evaluator');

        $evaluatorB = User::factory()->create();
        $evaluatorB->assignRole('evaluator');

        Assignment::create(['work_id' => $workA->id, 'evaluator_id' => $evaluatorA->id]);
        Assignment::create(['work_id' => $workA->id, 'evaluator_id' => $evaluatorB->id]);
        Assignment::create(['work_id' => $workB->id, 'evaluator_id' => $evaluatorA->id]);

        $this->assertCount(2, $workA->evaluators);
        $this->assertEqualsCanonicalizing(
            [$evaluatorA->id, $evaluatorB->id],
            $workA->evaluators->pluck('id')->all(),
        );

        $this->assertCount(2, $evaluatorA->assignedWorks);
        $this->assertEqualsCanonicalizing(
            [$workA->id, $workB->id],
            $evaluatorA->assignedWorks->pluck('id')->all(),
        );

        $this->assertCount(2, Assignment::forEvaluator($evaluatorA)->get());
        $this->assertTrue(Assignment::exists($workA, $evaluatorA));
        $this->assertFalse(Assignment::exists($workB, $evaluatorB));
    }

    public function test_assignment_factory_creates_evaluator_with_evaluator_role(): void
    {
        $assignment = Assignment::factory()->create();
        $selfAssigned = Assignment::factory()->selfAssigned()->create();

        $this->assertNotNull($assignment->work);
        $this->assertNotNull($assignment->evaluator);
        $this->assertTrue($assignment->evaluator->hasRole('evaluator'));
        $this->assertFalse($assignment->is_self_assigned);
        $this->assertTrue($selfAssigned->is_self_assigned);
    }

    public function test_deleting_work_cascades_assignments_while_deleting_user_is_restricted(): void
    {
        $workA = Work::factory()->create();
        $workB = Work::factory()->create();
        $evaluator = User::factory()->create();
        $evaluator->assignRole('evaluator');

        Assignment::create(['work_id' => $workA->id, 'evaluator_id' => $evaluator->id]);
        Assignment::create(['work_id' => $workB->id, 'evaluator_id' => $evaluator->id]);

        $this->assertDatabaseCount('assignments', 2);

        $workA->delete();

        $this->assertDatabaseCount('assignments', 1);

        $this->expectException(QueryException::class);

        $evaluator->delete();
    }
}
