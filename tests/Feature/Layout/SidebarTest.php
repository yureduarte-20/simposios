<?php

namespace Tests\Feature\Layout;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_admin_sidebar_displays_admin_navigation_and_logout_form(): void
    {
        $admin = User::factory()->create([
            'name' => 'Coordenação Geral',
            'email' => 'coord@simposio.local',
        ]);
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Gestão do evento')
            ->assertSee('Painel')
            ->assertSee('Simpósios')
            ->assertSee('Avaliadores')
            ->assertSee('Administrador')
            ->assertSee('Coordenação Geral')
            ->assertSee('coord@simposio.local')
            ->assertSee(route('logout'), false)
            ->assertDontSee('Meus Trabalhos')
            ->assertDontSee('Avaliação presencial');
    }

    public function test_evaluator_sidebar_displays_evaluator_navigation_and_qr_guidance(): void
    {
        $evaluator = User::factory()->create([
            'name' => 'Banca Avaliadora',
            'email' => 'banca@simposio.local',
        ]);
        $evaluator->assignRole('evaluator');

        $response = $this->actingAs($evaluator)->get(route('evaluator.works.index'));

        $response->assertOk()
            ->assertSee('Meus Trabalhos')
            ->assertSee('Avaliação presencial')
            ->assertSee('Avaliador')
            ->assertSee('Banca Avaliadora')
            ->assertSee('banca@simposio.local')
            ->assertSee(route('logout'), false)
            ->assertDontSee('Gestão do evento')
            ->assertDontSee(route('admin.dashboard'), false)
            ->assertDontSee('<span>Simpósios</span>', false)
            ->assertDontSee('<span>Avaliadores</span>', false);
    }
}
