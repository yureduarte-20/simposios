<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Symposia\SymposiumEvaluatorsManager;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SymposiumEvaluatorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_backfill_migration_links_all_evaluators_to_all_symposia_idempotently(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluatorOne = User::factory()->evaluator()->create();
        $evaluatorTwo = User::factory()->evaluator()->create();

        $symposiumOne = Symposium::factory()->create();
        $symposiumTwo = Symposium::factory()->active()->create();

        DB::table('symposium_evaluator')->delete();

        $migration = require database_path('migrations/2026_12_10_153600_backfill_symposium_evaluator_table.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseCount('symposium_evaluator', 4);
        $this->assertTrue($symposiumOne->hasEvaluator($evaluatorOne));
        $this->assertTrue($symposiumOne->hasEvaluator($evaluatorTwo));
        $this->assertTrue($symposiumTwo->hasEvaluator($evaluatorOne));
        $this->assertTrue($symposiumTwo->hasEvaluator($evaluatorTwo));
        $this->assertFalse($symposiumOne->hasEvaluator($admin));

        $this->assertEqualsCanonicalizing(
            [$symposiumOne->id, $symposiumTwo->id],
            $evaluatorOne->symposiums()->pluck('symposia.id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$evaluatorOne->id, $evaluatorTwo->id],
            $symposiumOne->evaluators()->pluck('users.id')->all(),
        );
    }

    public function test_admin_can_view_tab_and_add_or_remove_evaluators_from_symposium(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create(['name' => 'Simpósio Norte']);
        $evaluator = User::factory()->evaluator()->create(['name' => 'Avaliador João']);
        $work = Work::factory()->for($symposium)->create();

        $this->actingAs($admin)
            ->get(route('admin.symposia.show', $symposium))
            ->assertOk()
            ->assertSee(route('admin.symposia.evaluators.index', $symposium))
            ->assertSee('Avaliadores vinculados');

        $this->actingAs($admin)
            ->get(route('admin.symposia.evaluators.index', $symposium))
            ->assertOk()
            ->assertSeeLivewire(SymposiumEvaluatorsManager::class);

        Livewire::actingAs($admin)
            ->test(SymposiumEvaluatorsManager::class, ['symposium' => $symposium])
            ->assertSee('Nenhum avaliador vinculado')
            ->assertSee('Avaliador João')
            ->call('addEvaluator', $evaluator->id)
            ->assertHasNoErrors();

        $this->assertTrue($symposium->fresh()->hasEvaluator($evaluator));

        Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        Livewire::actingAs($admin)
            ->test(SymposiumEvaluatorsManager::class, ['symposium' => $symposium])
            ->call('removeEvaluator', $evaluator->id)
            ->assertHasNoErrors();

        $this->assertFalse($symposium->fresh()->hasEvaluator($evaluator));
        $this->assertDatabaseMissing('assignments', ['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
    }

    public function test_blocks_removing_evaluator_who_already_completed_evaluation_in_symposium(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        Criterion::factory()->for($symposium)->create(['max_score' => '10.00']);
        $work = Work::factory()->for($symposium)->create();
        $evaluator = User::factory()->evaluator()->create(['name' => 'Avaliadora Maria']);

        $symposium->evaluators()->attach($evaluator->id);
        $assignment = Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
        Evaluation::factory()->for($assignment)->create(['total_score' => '8.50']);

        Livewire::actingAs($admin)
            ->test(SymposiumEvaluatorsManager::class, ['symposium' => $symposium])
            ->call('removeEvaluator', $evaluator->id)
            ->assertHasErrors(['form']);

        $this->assertTrue($symposium->fresh()->hasEvaluator($evaluator));
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id]);
        $this->assertDatabaseCount('evaluations', 1);
    }

    public function test_non_admin_cannot_access_symposium_evaluators_page_and_closed_symposium_is_read_only(): void
    {
        $evaluator = User::factory()->evaluator()->create();
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $closedSymposium = Symposium::factory()->closed()->create();
        $closedSymposium->evaluators()->attach($evaluator->id);

        $this->actingAs($evaluator)
            ->get(route('admin.symposia.evaluators.index', $closedSymposium))
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(SymposiumEvaluatorsManager::class, ['symposium' => $closedSymposium])
            ->call('removeEvaluator', $evaluator->id)
            ->assertHasErrors(['form']);

        $this->assertTrue($closedSymposium->fresh()->hasEvaluator($evaluator));
    }
}
