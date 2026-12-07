<?php

namespace Tests\Feature\Admin;

use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkQrCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
        Http::preventStrayRequests();
    }

    public function test_admin_can_view_and_download_local_svg_qr_code(): void
    {
        config(['app.url' => 'https://evento.simposio.local']);
        app('url')->forceRootUrl('https://evento.simposio.local');
        app('url')->forceScheme('https');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create(['name' => 'Simpósio Científico', 'edition' => '2026']);
        $work = Work::factory()->for($symposium)->create(['code' => 'TRB-012', 'title' => 'Pesquisa de Campo']);

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.qrcode', [$symposium, $work]))
            ->assertOk()
            ->assertSee('Simpósio Científico')
            ->assertSee('Pesquisa de Campo')
            ->assertSee($work->presenter_names)
            ->assertSee('https://evento.simposio.local/avaliar/'.$work->uuid)
            ->assertSee('<svg', false);

        $this->get(route('admin.symposia.works.qrcode.download', [$symposium, $work]))
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename="qrcode-TRB-012.svg"')
            ->assertSee('<svg', false);
    }

    public function test_work_from_another_symposium_is_not_found_and_evaluators_are_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $evaluator = User::factory()->evaluator()->create();
        $first = Symposium::factory()->create();
        $second = Symposium::factory()->create();
        $work = Work::factory()->for($second)->create();

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.qrcode', [$first, $work]))
            ->assertNotFound();
        $this->actingAs($evaluator)
            ->get(route('admin.symposia.works.qrcode', [$second, $work]))
            ->assertForbidden();
        $this->get(route('admin.symposia.works.qrcode.download', [$second, $work]))
            ->assertForbidden();
    }
}
