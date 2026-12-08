<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Dashboard\SymposiaOverview;
use App\Models\Assignment;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_admin_dashboard_shows_progress_and_symposium_shortcuts(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->active()->create(['name' => 'Simpósio de Ciências', 'edition' => '2026']);
        $work = Work::factory()->for($symposium)->create();
        $evaluator = User::factory()->evaluator()->create();
        $assignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
        Evaluation::factory()->for($assignment)->create();
        Assignment::factory()->create(['work_id' => $work->id]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeLivewire(SymposiaOverview::class)
            ->assertSee('Simpósio de Ciências')
            ->assertSee('2026')
            ->assertSee('1 trabalhos · 1/2 avaliações')
            ->assertSee('50%')
            ->assertSee(route('admin.symposia.show', $symposium), false)
            ->assertSee(route('admin.symposia.ranking', $symposium), false);
    }

    public function test_dashboard_has_registration_empty_state_and_is_forbidden_to_evaluators(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Nenhum simpósio cadastrado')
            ->assertSee(route('admin.symposia.create'), false);

        $evaluator = User::factory()->evaluator()->create();
        $this->actingAs($evaluator)->get(route('admin.dashboard'))->assertForbidden();
    }
}
