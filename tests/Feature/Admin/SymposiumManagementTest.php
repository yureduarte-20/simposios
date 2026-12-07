<?php

namespace Tests\Feature\Admin;

use App\Enums\SymposiumStatus;
use App\Http\Controllers\Admin\SymposiumController;
use App\Livewire\Admin\Symposia\SymposiumForm;
use App\Livewire\Admin\Symposia\SymposiumTable;
use App\Models\Symposium;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SymposiumManagementTest extends TestCase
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

    public function test_admin_can_access_all_symposium_pages_and_tabs(): void
    {
        $symposium = Symposium::factory()->create([
            'name' => 'Simpósio Amazônico',
            'edition' => '2026',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.symposia.index'))
            ->assertOk()
            ->assertSeeLivewire(SymposiumTable::class);

        $this->actingAs($this->admin)
            ->get(route('admin.symposia.create'))
            ->assertOk()
            ->assertSeeLivewire(SymposiumForm::class);

        $this->actingAs($this->admin)
            ->get(route('admin.symposia.show', $symposium))
            ->assertOk()
            ->assertSee('Simpósio Amazônico')
            ->assertSee('Visão geral')
            ->assertSee('Critérios')
            ->assertSee('Trabalhos')
            ->assertSee('Distribuição')
            ->assertSee('Resultados');

        $this->actingAs($this->admin)
            ->get(route('admin.symposia.edit', $symposium))
            ->assertOk()
            ->assertSeeLivewire(SymposiumForm::class);
    }

    public function test_symposium_table_orders_searches_filters_and_renders_empty_state(): void
    {
        Livewire::actingAs($this->admin)
            ->test(SymposiumTable::class)
            ->assertSee('Nenhum simpósio cadastrado')
            ->assertSee('Cadastrar simpósio');

        $older = Symposium::factory()->create([
            'name' => 'Jornada de Química',
            'edition' => '2025',
            'start_date' => '2025-05-10',
            'end_date' => '2025-05-12',
        ]);

        $newer = Symposium::factory()->active()->create([
            'name' => 'Congresso de Computação',
            'edition' => 'XIII Edição',
            'start_date' => '2026-09-15',
            'end_date' => '2026-09-17',
        ]);

        Livewire::actingAs($this->admin)
            ->test(SymposiumTable::class)
            ->assertSeeInOrder(['Congresso de Computação', 'Jornada de Química'])
            ->set('search', 'xiii')
            ->assertSee('Congresso de Computação')
            ->assertDontSee('Jornada de Química')
            ->set('search', '')
            ->set('status', SymposiumStatus::Draft->value)
            ->assertSee('Jornada de Química')
            ->assertDontSee('Congresso de Computação');

        $this->assertNotNull($older->id);
        $this->assertNotNull($newer->id);
    }

    public function test_symposium_form_creates_draft_symposium_and_validates_dates(): void
    {
        Livewire::actingAs($this->admin)
            ->test(SymposiumForm::class)
            ->set('name', 'Simpósio de Engenharia')
            ->set('edition', '2026')
            ->set('start_date', '2026-10-15')
            ->set('end_date', '2026-10-10')
            ->call('save')
            ->assertHasErrors(['end_date'])
            ->assertSee('A data de término deve ser igual ou posterior à data de início.');

        $this->assertDatabaseCount('symposia', 0);

        $component = Livewire::actingAs($this->admin)
            ->test(SymposiumForm::class)
            ->set('name', 'Simpósio de Engenharia')
            ->set('edition', '2026')
            ->set('start_date', '2026-10-15')
            ->set('end_date', '2026-10-18')
            ->set('description', 'Evento técnico anual.')
            ->call('save')
            ->assertHasNoErrors();

        $created = Symposium::query()->first();

        $this->assertNotNull($created);
        $this->assertSame(SymposiumStatus::Draft, $created->status);
        $this->assertSame('Simpósio salvo.', session('success'));
        $component->assertRedirect(route('admin.symposia.show', $created));
    }

    public function test_symposium_form_updates_active_symposium_without_changing_status(): void
    {
        $symposium = Symposium::factory()->active()->create([
            'name' => 'Nome Inicial',
            'edition' => '2026',
        ]);

        Livewire::actingAs($this->admin)
            ->test(SymposiumForm::class, ['symposium' => $symposium])
            ->set('name', 'Nome Atualizado')
            ->set('edition', '2026/2')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.symposia.show', $symposium));

        $fresh = $symposium->fresh();
        $this->assertSame('Nome Atualizado', $fresh->name);
        $this->assertSame('2026/2', $fresh->edition);
        $this->assertSame(SymposiumStatus::Active, $fresh->status);
    }

    public function test_closed_symposium_is_read_only_and_rejects_save_attempts(): void
    {
        $closed = Symposium::factory()->closed()->create([
            'name' => 'Simpósio Encerrado',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.symposia.edit', $closed))
            ->assertOk()
            ->assertSee('Simpósio encerrado');

        Livewire::actingAs($this->admin)
            ->test(SymposiumForm::class, ['symposium' => $closed])
            ->assertSet('readOnly', true)
            ->set('name', 'Tentativa de Alteração')
            ->call('save')
            ->assertHasErrors(['form'])
            ->assertNoRedirect();

        $this->assertSame('Simpósio Encerrado', $closed->fresh()->name);
    }

    public function test_evaluator_is_forbidden_from_all_admin_symposium_routes(): void
    {
        $symposium = Symposium::factory()->create();

        $routes = [
            route('admin.symposia.index'),
            route('admin.symposia.create'),
            route('admin.symposia.show', $symposium),
            route('admin.symposia.edit', $symposium),
        ];

        foreach ($routes as $uri) {
            $this->actingAs($this->evaluator)
                ->get($uri)
                ->assertForbidden();
        }
    }

    public function test_all_symposium_routes_use_controllers_and_not_full_page_livewire(): void
    {
        $symposiumRouteNames = [
            'admin.symposia.index',
            'admin.symposia.create',
            'admin.symposia.show',
            'admin.symposia.edit',
        ];

        foreach ($symposiumRouteNames as $name) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Route [{$name}] not registered.");
            $this->assertStringContainsString(
                SymposiumController::class,
                $route->getActionName(),
            );
        }
    }
}
