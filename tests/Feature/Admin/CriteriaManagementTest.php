<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Criteria\CriteriaManager;
use App\Models\Criterion;
use App\Models\Symposium;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CriteriaManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->evaluator = User::factory()->create();
        $this->evaluator->assignRole('evaluator');
    }

    public function test_admin_can_access_criteria_page_while_evaluator_is_forbidden(): void
    {
        $symposium = Symposium::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.symposia.criteria.index', $symposium))
            ->assertOk()
            ->assertSeeLivewire(CriteriaManager::class)
            ->assertSee('0,00 / 10,00 — Restam 10,00 pontos');

        $this->actingAs($this->evaluator)
            ->get(route('admin.symposia.criteria.index', $symposium))
            ->assertForbidden();
    }

    public function test_adding_criteria_up_to_ten_updates_budget_indicator(): void
    {
        $symposium = Symposium::factory()->create();

        $component = Livewire::actingAs($this->admin)
            ->test(CriteriaManager::class, ['symposium' => $symposium]);

        $component
            ->set('name', 'Coerência')
            ->set('max_score', '2,00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('2,00 / 10,00 — Restam 8,00 pontos')
            ->set('name', 'Domínio no Assunto')
            ->set('max_score', '3,00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('5,00 / 10,00 — Restam 5,00 pontos')
            ->set('name', 'Metodologia')
            ->set('max_score', '3,00')
            ->call('save')
            ->assertHasNoErrors()
            ->set('name', 'Apresentação Visual')
            ->set('max_score', '2,00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('10,00 / 10,00 — Restam 0,00 pontos')
            ->assertSee('Pontuação completa');

        $this->assertDatabaseCount('criteria', 4);
    }

    public function test_adding_criterion_above_remaining_budget_is_blocked(): void
    {
        $symposium = Symposium::factory()->create();
        Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Base',
            'max_score' => '8.00',
            'display_order' => 1,
        ]);

        Livewire::actingAs($this->admin)
            ->test(CriteriaManager::class, ['symposium' => $symposium])
            ->set('name', 'Excedente')
            ->set('max_score', '2,50')
            ->call('save')
            ->assertHasErrors(['max_score'])
            ->assertSee('A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: 2,00.');

        $this->assertDatabaseCount('criteria', 1);
    }

    public function test_editing_criterion_recalculates_budget_ignoring_previous_value(): void
    {
        $symposium = Symposium::factory()->create();
        $first = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Coerência',
            'max_score' => '4.00',
            'display_order' => 1,
        ]);
        Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Metodologia',
            'max_score' => '5.00',
            'display_order' => 2,
        ]);

        Livewire::actingAs($this->admin)
            ->test(CriteriaManager::class, ['symposium' => $symposium])
            ->call('edit', $first->id)
            ->assertSet('editingId', $first->id)
            ->assertSet('max_score', '4,00')
            ->set('name', 'Coerência Atualizada')
            ->set('max_score', '5,00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('editingId', null)
            ->assertSee('10,00 / 10,00 — Restam 0,00 pontos');

        $fresh = $first->fresh();
        $this->assertSame('Coerência Atualizada', $fresh->name);
        $this->assertSame('5.00', $fresh->max_score->toString());
    }

    public function test_reordering_criteria_persists_display_order(): void
    {
        $symposium = Symposium::factory()->create();
        $first = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Primeiro',
            'display_order' => 1,
        ]);
        $second = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Segundo',
            'display_order' => 2,
        ]);
        $third = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Terceiro',
            'display_order' => 3,
        ]);

        Livewire::actingAs($this->admin)
            ->test(CriteriaManager::class, ['symposium' => $symposium])
            ->call('move', $third->id, 'up')
            ->assertSeeInOrder(['Primeiro', 'Terceiro', 'Segundo'])
            ->call('move', $first->id, 'down')
            ->assertSeeInOrder(['Terceiro', 'Primeiro', 'Segundo']);

        $this->assertSame(1, $third->fresh()->display_order);
        $this->assertSame(2, $first->fresh()->display_order);
        $this->assertSame(3, $second->fresh()->display_order);
    }

    public function test_deleting_criterion_frees_budget(): void
    {
        $symposium = Symposium::factory()->create();
        $criterion = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Critério Removível',
            'max_score' => '3.50',
            'display_order' => 1,
        ]);

        Livewire::actingAs($this->admin)
            ->test(CriteriaManager::class, ['symposium' => $symposium])
            ->assertSee('3,50 / 10,00 — Restam 6,50 pontos')
            ->call('delete', $criterion->id)
            ->assertSee('0,00 / 10,00 — Restam 10,00 pontos');

        $this->assertDatabaseCount('criteria', 0);
    }

    public function test_cannot_manipulate_criterion_from_another_symposium(): void
    {
        $symposiumA = Symposium::factory()->create();
        $symposiumB = Symposium::factory()->create();
        $foreignCriterion = Criterion::factory()->create([
            'symposium_id' => $symposiumB->id,
            'max_score' => '3.00',
        ]);

        foreach (['edit', 'delete'] as $method) {
            Livewire::actingAs($this->admin)
                ->test(CriteriaManager::class, ['symposium' => $symposiumA])
                ->call($method, $foreignCriterion->id)
                ->assertNotFound();
        }

        Livewire::actingAs($this->admin)
            ->test(CriteriaManager::class, ['symposium' => $symposiumA])
            ->call('move', $foreignCriterion->id, 'up')
            ->assertNotFound();

        $this->assertDatabaseHas('criteria', [
            'id' => $foreignCriterion->id,
            'symposium_id' => $symposiumB->id,
            'max_score' => '3.00',
        ]);
    }

    public function test_closed_symposium_blocks_all_criterion_mutations(): void
    {
        $closed = Symposium::factory()->closed()->create();
        $criterion = Criterion::factory()->create([
            'symposium_id' => $closed->id,
            'name' => 'Critério Travado',
            'max_score' => '5.00',
            'display_order' => 1,
        ]);

        Livewire::actingAs($this->admin)
            ->test(CriteriaManager::class, ['symposium' => $closed])
            ->assertSee('Simpósio encerrado')
            ->set('name', 'Novo Critério')
            ->set('max_score', '2,00')
            ->call('save')
            ->assertHasErrors(['form'])
            ->call('delete', $criterion->id)
            ->assertHasErrors(['form'])
            ->call('move', $criterion->id, 'up');

        $this->assertDatabaseCount('criteria', 1);
        $this->assertSame('Critério Travado', $criterion->fresh()->name);
    }
}
