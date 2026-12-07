<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\LoginForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_login_screen_renders_successfully_and_register_route_does_not_exist(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertViewIs('auth.login');
        $response->assertSeeLivewire(LoginForm::class);

        $this->get('/register')->assertNotFound();
    }

    public function test_admin_can_authenticate_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.teste@simposio.local',
            'password' => 'segredo123',
        ]);
        $admin->assignRole('admin');

        Livewire::test(LoginForm::class)
            ->set('email', 'admin.teste@simposio.local')
            ->set('password', 'segredo123')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewIs('admin.dashboard');
    }

    public function test_evaluator_can_authenticate_and_is_redirected_to_evaluator_works(): void
    {
        $evaluator = User::factory()->create([
            'email' => 'avaliador.teste@simposio.local',
            'password' => 'segredo123',
        ]);
        $evaluator->assignRole('evaluator');

        Livewire::test(LoginForm::class)
            ->set('email', 'avaliador.teste@simposio.local')
            ->set('password', 'segredo123')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('evaluator.works.index'));

        $this->assertAuthenticatedAs($evaluator);

        $this->get(route('evaluator.works.index'))
            ->assertOk()
            ->assertViewIs('evaluator.works.index');
    }

    public function test_cross_role_access_is_forbidden(): void
    {
        $evaluator = User::factory()->create();
        $evaluator->assignRole('evaluator');

        $this->actingAs($evaluator)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('evaluator.works.index'))
            ->assertForbidden();
    }

    public function test_user_is_redirected_to_intended_url_after_login(): void
    {
        $evaluator = User::factory()->create([
            'email' => 'qrcode.avaliador@simposio.local',
            'password' => 'segredo123',
        ]);
        $evaluator->assignRole('evaluator');

        $intendedPath = '/avaliador/trabalhos?qr=trabalho-uuid-123';

        $this->get($intendedPath)
            ->assertRedirect(route('login'));

        Livewire::test(LoginForm::class)
            ->set('email', 'qrcode.avaliador@simposio.local')
            ->set('password', 'segredo123')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(url($intendedPath));

        $this->assertAuthenticatedAs($evaluator);
    }

    public function test_authentication_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'invalido@simposio.local',
            'password' => 'senha-correta',
        ]);
        $user->assignRole('evaluator');

        Livewire::test(LoginForm::class)
            ->set('email', 'invalido@simposio.local')
            ->set('password', 'senha-errada')
            ->call('authenticate')
            ->assertHasErrors(['email'])
            ->assertSet('password', '');

        $this->assertGuest();
    }

    public function test_login_without_remember_me_does_not_set_recaller_cookie(): void
    {
        $user = User::factory()->create([
            'email' => 'semlembrar@simposio.local',
            'password' => 'segredo123',
            'remember_token' => null,
        ]);
        $user->assignRole('evaluator');

        Livewire::test(LoginForm::class)
            ->set('email', 'semlembrar@simposio.local')
            ->set('password', 'segredo123')
            ->set('remember', false)
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('evaluator.works.index'));

        $this->assertFalse(Cookie::hasQueued(Auth::getRecallerName()));
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_remember_me_sets_recaller_cookie_and_token(): void
    {
        $user = User::factory()->create([
            'email' => 'lembrar@simposio.local',
            'password' => 'segredo123',
            'remember_token' => null,
        ]);
        $user->assignRole('evaluator');

        Livewire::test(LoginForm::class)
            ->set('email', 'lembrar@simposio.local')
            ->set('password', 'segredo123')
            ->set('remember', true)
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('evaluator.works.index'));

        $recallerCookie = Cookie::queued(Auth::getRecallerName());

        $this->assertNotNull($recallerCookie);
        $this->assertNotNull($user->fresh()->remember_token);
        $this->assertStringContainsString(
            $user->getAuthIdentifier().'|'.$user->fresh()->remember_token,
            (string) $recallerCookie->getValue(),
        );
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'ratelimit@simposio.local',
            'password' => 'segredo123',
        ]);
        $user->assignRole('evaluator');

        for ($attempt = 1; $attempt <= LoginForm::MAX_ATTEMPTS; $attempt++) {
            Livewire::test(LoginForm::class)
                ->set('email', 'ratelimit@simposio.local')
                ->set('password', 'senha-incorreta')
                ->call('authenticate')
                ->assertHasErrors(['email']);
        }

        $blockedComponent = Livewire::test(LoginForm::class)
            ->set('email', 'ratelimit@simposio.local')
            ->set('password', 'segredo123')
            ->call('authenticate')
            ->assertHasErrors(['email']);

        $emailErrors = $blockedComponent->errors()->get('email');
        $this->assertNotEmpty($emailErrors);
        $this->assertStringContainsString('Muitas tentativas de acesso', $emailErrors[0]);
        $this->assertMatchesRegularExpression('/\d+\s+segundos?/', $emailErrors[0]);
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_regenerates_token(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user);
        session(['contexto_temporario' => 'ativo']);

        $oldSessionId = session()->getId();
        $oldToken = session()->token();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertFalse(session()->has('contexto_temporario'));
    }
}
