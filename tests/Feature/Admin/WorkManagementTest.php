<?php

namespace Tests\Feature\Admin;

use App\Actions\Works\DeleteWork;
use App\Actions\Works\SaveWork;
use App\Models\Assignment;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);
    }

    public function test_saves_presenters_and_preserves_uuid_when_editing(): void
    {
        $symposium = Symposium::factory()->create();
        $action = app(SaveWork::class);
        $work = $action->handle($symposium, ['code' => 'TRB-1', 'title' => 'Trabalho', 'thematic_area' => 'Ciência'], [
            ['name' => 'Pessoa A', 'is_main' => true],
            ['name' => 'Pessoa B', 'is_main' => false],
        ]);
        $uuid = $work->uuid;

        $updated = $action->handle($symposium, ['code' => 'TRB-1', 'title' => 'Título atualizado'], [
            ['name' => 'Pessoa B', 'is_main' => true],
        ], $work);

        $this->assertSame($uuid, $updated->uuid);
        $this->assertSame('Título atualizado', $updated->title);
        $this->assertSame('Pessoa B', $updated->presenters->sole()->name);
    }

    public function test_requires_exactly_one_main_presenter_and_blocks_deleting_evaluated_work(): void
    {
        $symposium = Symposium::factory()->create();
        try {
            app(SaveWork::class)->handle($symposium, ['title' => 'Inválido'], [['name' => 'A', 'is_main' => false]]);
            $this->fail('Apresentador principal é obrigatório.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('presenters', $exception->errors());
        }

        $work = Work::factory()->for($symposium)->create();
        $evaluator = User::factory()->evaluator()->create();
        $assignment = Assignment::factory()->create(['work_id' => $work->id, 'evaluator_id' => $evaluator->id]);
        Evaluation::factory()->for($assignment)->create();

        try {
            app(DeleteWork::class)->handle($work);
            $this->fail('Trabalho avaliado não pode ser removido.');
        } catch (ValidationException $exception) {
            $this->assertSame('Este trabalho já possui avaliações registradas e não pode ser removido.', $exception->errors()['form'][0]);
        }
        $this->assertDatabaseHas('works', ['id' => $work->id]);
    }

    public function test_admin_pages_render_for_work_evaluator_and_assignment_management(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $symposium = Symposium::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.symposia.works.index', $symposium))
            ->assertOk()->assertSee('Trabalhos');
        $this->get(route('admin.symposia.works.create', $symposium))->assertOk()->assertSee('Apresentadores');
        $this->get(route('admin.evaluators.index'))->assertOk()->assertSee('Avaliadores');
        $this->get(route('admin.evaluators.create'))->assertOk()->assertSee('Novo avaliador');
        $this->get(route('admin.symposia.assignments.index', $symposium))->assertOk()->assertSee('Por avaliador');
    }

    public function test_scoped_work_edit_route_returns_not_found_for_another_symposium(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $first = Symposium::factory()->create();
        $second = Symposium::factory()->create();
        $work = Work::factory()->for($second)->create();

        $this->actingAs($admin)->get(route('admin.symposia.works.edit', [$first, $work]))->assertNotFound();
    }
}
