<?php

namespace Tests\Feature\Admin;

use App\Enums\SymposiumStatus;
use App\Livewire\Admin\Criteria\CriteriaManager;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CriteriaLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_symposium_allows_details_but_not_structure_changes(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create();
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00']);

        Livewire::actingAs($admin)->test(CriteriaManager::class, ['symposium' => $symposium])
            ->call('edit', $criterion->id)
            ->set('name', 'Novo nome')
            ->set('description', 'Nova orientação')
            ->set('max_score', '10,00')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Novo nome', $criterion->fresh()->name);

        Livewire::actingAs($admin)->test(CriteriaManager::class, ['symposium' => $symposium])
            ->set('name', 'Novo critério')
            ->set('max_score', '1,00')
            ->call('save')
            ->assertHasErrors(['form']);

        $this->assertDatabaseCount('criteria', 1);
    }

    public function test_draft_with_evaluations_cannot_change_criterion_structure(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create();
        $criterion = Criterion::factory()->for($symposium)->create(['max_score' => '10.00']);
        $work = Work::factory()->for($symposium)->create();
        $evaluator = User::factory()->evaluator()->create();
        $assignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
        Evaluation::factory()->for($assignment)->create();

        Livewire::actingAs($admin)->test(CriteriaManager::class, ['symposium' => $symposium])
            ->call('delete', $criterion->id)
            ->assertHasErrors(['form']);

        $this->assertSame(SymposiumStatus::Draft, $symposium->fresh()->status);
        $this->assertDatabaseHas('criteria', ['id' => $criterion->id]);
    }
}
