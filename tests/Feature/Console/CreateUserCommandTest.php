<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_creates_admin_user_interactively_with_role_select(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Nome completo', 'Maria Coordenadora')
            ->expectsQuestion('E-mail', 'Maria.Admin@Simposio.local')
            ->expectsQuestion('Senha', 'segredo123')
            ->expectsQuestion('Confirme a senha', 'segredo123')
            ->expectsChoice('Tipo de usuário', 'admin', [
                'admin' => 'Administrador (admin)',
                'evaluator' => 'Avaliador (evaluator)',
            ])
            ->assertSuccessful();

        $user = User::query()->where('email', 'maria.admin@simposio.local')->first();

        $this->assertNotNull($user);
        $this->assertSame('Maria Coordenadora', $user->name);
        $this->assertTrue($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('evaluator'));
        $this->assertTrue(Auth::attempt([
            'email' => 'maria.admin@simposio.local',
            'password' => 'segredo123',
        ]));
    }

    public function test_creates_evaluator_user_interactively_with_role_select(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Nome completo', 'João Avaliador')
            ->expectsQuestion('E-mail', 'joao.avaliador@simposio.local')
            ->expectsQuestion('Senha', 'segredo123')
            ->expectsQuestion('Confirme a senha', 'segredo123')
            ->expectsChoice('Tipo de usuário', 'evaluator', [
                'admin' => 'Administrador (admin)',
                'evaluator' => 'Avaliador (evaluator)',
            ])
            ->assertSuccessful();

        $user = User::query()->where('email', 'joao.avaliador@simposio.local')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('evaluator'));
        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_creates_user_non_interactively_using_options(): void
    {
        $this->artisan('app:create-user', [
            '--name' => '  Carlos Admin  ',
            '--email' => 'CARLOS@SIMPOSIO.LOCAL',
            '--password' => 'senhaSegura99',
            '--role' => 'admin',
        ])->assertSuccessful();

        $user = User::query()->where('email', 'carlos@simposio.local')->first();

        $this->assertNotNull($user);
        $this->assertSame('Carlos Admin', $user->name);
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue(Auth::attempt([
            'email' => 'carlos@simposio.local',
            'password' => 'senhaSegura99',
        ]));
    }

    public function test_fails_when_role_is_invalid(): void
    {
        $this->artisan('app:create-user', [
            '--name' => 'Usuário Inválido',
            '--email' => 'invalido@simposio.local',
            '--password' => 'senhaSegura99',
            '--role' => 'superadmin',
        ])
            ->expectsOutputToContain('Tipo de usuário inválido')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_fails_when_email_already_exists(): void
    {
        User::factory()->create([
            'email' => 'duplicado@simposio.local',
        ]);

        $this->artisan('app:create-user', [
            '--name' => 'Outro Usuário',
            '--email' => 'DUPLICADO@simposio.local',
            '--password' => 'senhaSegura99',
            '--role' => 'evaluator',
        ])
            ->expectsOutputToContain('Já existe um usuário cadastrado com este e-mail.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
