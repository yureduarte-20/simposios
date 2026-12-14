<?php

namespace Tests\Feature\Auth;

use App\Livewire\Admin\Evaluators\EvaluatorTable;
use App\Livewire\Admin\Symposia\SymposiumEvaluatorsManager;
use App\Models\Assignment;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use App\Services\Auth\ImpersonationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_admin_can_impersonate_active_evaluator_see_banner_and_revert(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Principal']);
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create(['name' => 'Avaliador Presencial']);
        $symposium = Symposium::factory()->active()->create();
        $symposium->evaluators()->attach($evaluator->id);
        $work = Work::factory()->for($symposium)->create(['title' => 'Trabalho Impersonado']);
        Assignment::create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);

        $this->actingAs($admin)
            ->post(route('admin.evaluators.impersonate', $evaluator), [
                'return_url' => route('admin.symposia.evaluators.index', $symposium),
            ])
            ->assertRedirect(route('evaluator.works.index'))
            ->assertSessionHas(ImpersonationManager::SESSION_IMPERSONATOR_ID, $admin->id);

        $this->assertAuthenticatedAs($evaluator);

        $this->get(route('evaluator.works.index'))
            ->assertOk()
            ->assertSee('Acessando como')
            ->assertSee('Avaliador Presencial')
            ->assertSee('Admin: Admin Principal')
            ->assertSee('Voltar para Admin')
            ->assertSee('Trabalho Impersonado');

        $this->get(route('evaluation.show', $work))
            ->assertOk()
            ->assertSee('Acessando como')
            ->assertSee('Voltar para Admin');

        $this->get(route('admin.dashboard'))->assertForbidden();

        $this->post(route('impersonate.leave'))
            ->assertRedirect('/admin/simposios/'.$symposium->id.'/avaliadores')
            ->assertSessionMissing(ImpersonationManager::SESSION_IMPERSONATOR_ID);

        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Voltar para Admin');
    }

    public function test_impersonation_rejects_external_or_non_admin_return_urls(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create();

        $this->actingAs($admin)
            ->post(route('admin.evaluators.impersonate', $evaluator), [
                'return_url' => 'https://malicious.example/admin/dashboard',
            ])
            ->assertRedirect(route('evaluator.works.index'));

        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('admin.evaluators.index'));

        $this->actingAs($admin)
            ->post(route('admin.evaluators.impersonate', $evaluator), [
                'return_url' => '/avaliador/trabalhos',
            ])
            ->assertRedirect(route('evaluator.works.index'));

        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('admin.evaluators.index'));
    }

    public function test_non_admin_and_guest_cannot_impersonate_and_non_impersonating_user_cannot_leave(): void
    {
        $evaluatorA = User::factory()->evaluator()->create();
        $evaluatorB = User::factory()->evaluator()->create();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->post(route('admin.evaluators.impersonate', $evaluatorA))
            ->assertRedirect(route('login'));

        $this->actingAs($evaluatorA)
            ->post(route('admin.evaluators.impersonate', $evaluatorB))
            ->assertForbidden();

        $this->actingAs($evaluatorA)
            ->post(route('impersonate.leave'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('impersonate.leave'))
            ->assertForbidden();
    }

    public function test_admin_cannot_impersonate_other_admin_self_nested_or_inactive_evaluator(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $otherAdmin = User::factory()->create();
        $otherAdmin->assignRole('admin');
        $dualRoleUser = User::factory()->evaluator()->create();
        $dualRoleUser->assignRole('admin');
        $inactiveEvaluator = User::factory()->evaluator()->inactive()->create();
        $activeEvaluator = User::factory()->evaluator()->create();

        $this->actingAs($admin)->post(route('admin.evaluators.impersonate', $admin))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.evaluators.impersonate', $otherAdmin))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.evaluators.impersonate', $dualRoleUser))->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.evaluators.index'))
            ->post(route('admin.evaluators.impersonate', $inactiveEvaluator))
            ->assertRedirect(route('admin.evaluators.index'))
            ->assertSessionHas('error');

        $this->assertAuthenticatedAs($admin);
        $this->assertFalse(session()->has(ImpersonationManager::SESSION_IMPERSONATOR_ID));

        $this->actingAs($admin)
            ->post(route('admin.evaluators.impersonate', $activeEvaluator))
            ->assertRedirect(route('evaluator.works.index'));

        // Segunda impersonação aninhada é bloqueada pelo middleware role:admin (e também pelo ImpersonationManager)
        $this->post(route('admin.evaluators.impersonate', $inactiveEvaluator))
            ->assertForbidden();
    }

    public function test_admin_can_still_revert_if_impersonated_evaluator_is_deactivated(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create();

        $this->actingAs($admin)
            ->post(route('admin.evaluators.impersonate', $evaluator))
            ->assertRedirect(route('evaluator.works.index'));

        $evaluator->forceFill(['is_active' => false])->save();

        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('admin.evaluators.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_session_is_invalidated_when_original_admin_loses_access_before_leave(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create();

        $this->actingAs($admin)
            ->post(route('admin.evaluators.impersonate', $evaluator))
            ->assertRedirect(route('evaluator.works.index'));

        $admin->forceFill(['is_active' => false])->save();

        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_clears_impersonation_session(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create();

        $this->actingAs($admin)
            ->post(route('admin.evaluators.impersonate', $evaluator))
            ->assertRedirect(route('evaluator.works.index'));

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertFalse(session()->has(ImpersonationManager::SESSION_IMPERSONATOR_ID));
    }

    public function test_evaluator_tables_show_impersonate_button_only_for_active_evaluators(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $activeEvaluator = User::factory()->evaluator()->create(['name' => 'Avaliador Ativo']);
        $inactiveEvaluator = User::factory()->evaluator()->inactive()->create(['name' => 'Avaliador Inativo']);
        $symposium = Symposium::factory()->create();
        $symposium->evaluators()->attach([$activeEvaluator->id, $inactiveEvaluator->id]);

        Livewire::actingAs($admin)->test(EvaluatorTable::class)
            ->assertSeeHtml(route('admin.evaluators.impersonate', $activeEvaluator))
            ->assertDontSeeHtml(route('admin.evaluators.impersonate', $inactiveEvaluator));

        Livewire::actingAs($admin)->test(SymposiumEvaluatorsManager::class, ['symposium' => $symposium])
            ->assertSeeHtml(route('admin.evaluators.impersonate', $activeEvaluator))
            ->assertDontSeeHtml(route('admin.evaluators.impersonate', $inactiveEvaluator));
    }
}
