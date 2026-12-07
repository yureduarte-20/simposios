<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureUserIsActive;
use App\Livewire\Auth\LoginForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class InactiveUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_new_users_default_to_active_and_is_active_is_guarded_against_mass_assignment(): void
    {
        $defaultUser = User::create([
            'name' => 'Usuário Padrão',
            'email' => 'padrao@simposio.local',
            'password' => 'segredo123',
        ]);

        $guardedUser = User::create([
            'name' => 'Usuário Mass Assignment',
            'email' => 'guarded@simposio.local',
            'password' => 'segredo123',
            'is_active' => false,
        ]);

        $this->assertTrue($defaultUser->fresh()->is_active);
        $this->assertTrue($guardedUser->fresh()->is_active);
    }

    public function test_inactive_user_cannot_authenticate_and_does_not_consume_rate_limit(): void
    {
        $evaluator = User::factory()->inactive()->create([
            'email' => 'inativo@simposio.local',
            'password' => 'segredo123',
        ]);
        $evaluator->assignRole('evaluator');

        $throttleKey = 'inativo@simposio.local|127.0.0.1';
        RateLimiter::clear($throttleKey);

        Livewire::test(LoginForm::class)
            ->set('email', 'inativo@simposio.local')
            ->set('password', 'segredo123')
            ->call('authenticate')
            ->assertHasErrors(['email'])
            ->assertSee(EnsureUserIsActive::INACTIVE_MESSAGE)
            ->assertSet('password', '');

        $this->assertGuest();
        $this->assertSame(0, RateLimiter::attempts($throttleKey));
    }

    public function test_deactivated_admin_is_logged_out_on_next_admin_request(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin);
        $admin->forceFill(['is_active' => false])->save();

        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => EnsureUserIsActive::INACTIVE_MESSAGE]);
        $this->assertGuest();
    }

    public function test_deactivated_evaluator_is_logged_out_on_next_evaluator_request(): void
    {
        $evaluator = User::factory()->create();
        $evaluator->assignRole('evaluator');

        $this->actingAs($evaluator);
        $evaluator->forceFill(['is_active' => false])->save();

        $response = $this->get(route('evaluator.works.index'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => EnsureUserIsActive::INACTIVE_MESSAGE]);
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(EnsureUserIsActive::INACTIVE_MESSAGE);
    }

    public function test_remember_me_cookie_does_not_grant_access_to_inactive_user(): void
    {
        $evaluator = User::factory()->create([
            'email' => 'lembrar.inativo@simposio.local',
            'password' => 'segredo123',
            'remember_token' => 'token-lembrar-123',
        ]);
        $evaluator->assignRole('evaluator');

        $evaluator->forceFill(['is_active' => false])->save();

        $recallerValue = $evaluator->getAuthIdentifier()
            .'|'.$evaluator->remember_token
            .'|'.$evaluator->getAuthPassword();

        $response = $this->withCookie(Auth::getRecallerName(), $recallerValue)
            ->get(route('evaluator.works.index'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => EnsureUserIsActive::INACTIVE_MESSAGE]);
        $this->assertGuest();
    }

    public function test_active_and_evaluators_scopes_filter_correctly(): void
    {
        $activeEvaluator = User::factory()->create(['email' => 'eval.ativo@simposio.local']);
        $activeEvaluator->assignRole('evaluator');

        $inactiveEvaluator = User::factory()->inactive()->create(['email' => 'eval.inativo@simposio.local']);
        $inactiveEvaluator->assignRole('evaluator');

        $activeAdmin = User::factory()->create(['email' => 'admin.ativo@simposio.local']);
        $activeAdmin->assignRole('admin');

        $inactiveAdmin = User::factory()->inactive()->create(['email' => 'admin.inativo@simposio.local']);
        $inactiveAdmin->assignRole('admin');

        $activeEvaluators = User::evaluators()->active()->get();
        $this->assertCount(1, $activeEvaluators);
        $this->assertTrue($activeEvaluators->first()->is($activeEvaluator));

        $activeUsers = User::active()->pluck('id')->all();
        $this->assertEqualsCanonicalizing(
            [$activeEvaluator->id, $activeAdmin->id],
            $activeUsers,
        );
    }
}
