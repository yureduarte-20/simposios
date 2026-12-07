<?php

namespace Tests\Feature\Admin;

use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class QrCodePrintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_page_prints_one_card_for_each_work_in_the_symposium(): void
    {
        config(['app.url' => 'https://evento.simposio.local']);
        app('url')->forceRootUrl('https://evento.simposio.local');
        app('url')->forceScheme('https');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create(['name' => 'Simpósio de Pesquisa', 'edition' => '2026']);
        $first = Work::factory()->for($symposium)->create(['code' => 'TRB-01', 'title' => 'Análise de Dados']);
        Work::factory()->for($symposium)->create(['code' => 'TRB-02', 'title' => 'Ecologia Regional']);
        $foreignSymposium = Symposium::factory()->create();
        Work::factory()->for($foreignSymposium)->create(['code' => 'OUTRO-01', 'title' => 'Outro Simpósio']);

        $this->actingAs($admin)->get(route('admin.symposia.qrcodes.print', $symposium))
            ->assertOk()
            ->assertSee('Simpósio de Pesquisa')
            ->assertSee('Análise de Dados')
            ->assertSee('Ecologia Regional')
            ->assertSee($first->mainPresenter->name)
            ->assertSee('break-inside-avoid')
            ->assertSee('print:hidden')
            ->assertSee('window.print()', false)
            ->assertDontSee('Outro Simpósio')
            ->assertDontSee('OUTRO-01');
    }

    public function test_empty_symposium_links_to_work_registration_and_evaluator_is_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create();

        $this->actingAs($admin)->get(route('admin.symposia.qrcodes.print', $symposium))
            ->assertOk()
            ->assertSee('Nenhum trabalho cadastrado')
            ->assertSee(route('admin.symposia.works.create', $symposium), false);

        $evaluator = User::factory()->evaluator()->create();
        $this->actingAs($evaluator)->get(route('admin.symposia.qrcodes.print', $symposium))->assertForbidden();
    }
}
