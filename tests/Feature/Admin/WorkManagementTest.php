<?php

namespace Tests\Feature\Admin;

use App\Actions\ThematicAreas\CreateThematicArea;
use App\Actions\Works\DeleteWork;
use App\Actions\Works\SaveWork;
use App\Enums\WorkTypePresentation;
use App\Livewire\Admin\Works\WorkForm;
use App\Livewire\Admin\Works\WorkTable;
use App\Models\Assignment;
use App\Models\Evaluation;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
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
        $area = app(CreateThematicArea::class)->handle($symposium, 'Ciência');
        $action = app(SaveWork::class);
        $work = $action->handle($symposium, ['code' => 'TRB-1', 'title' => 'Trabalho', 'thematic_area_id' => $area->id], [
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
        $this->assertNull($updated->thematic_area_id);
    }

    public function test_thematic_area_is_scoped_to_symposium_and_duplicate_names_are_normalized(): void
    {
        $first = Symposium::factory()->create();
        $second = Symposium::factory()->create();
        $area = app(CreateThematicArea::class)->handle($first, '  Ciências   Humanas ');

        $this->assertSame('Ciências Humanas', $area->name);
        $this->assertSame('ciências humanas', $area->normalized_name);
        $this->assertNotSame($area->id, app(CreateThematicArea::class)->handle($second, 'Ciências Humanas')->id);

        try {
            app(CreateThematicArea::class)->handle($first, 'ciências humanas');
            $this->fail('A área duplicada após normalização deve ser rejeitada.');
        } catch (ValidationException $exception) {
            $this->assertSame('Esta área temática já existe neste simpósio.', $exception->errors()['thematicAreaName'][0]);
        }

        $work = Work::factory()->for($second)->create();
        try {
            app(SaveWork::class)->handle($second, [
                'title' => 'Área estrangeira',
                'thematic_area_id' => $area->id,
            ], [['name' => 'Pessoa', 'is_main' => true]], $work);
            $this->fail('Não deve aceitar área de outro simpósio.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('thematic_area_id', $exception->errors());
        }
    }

    public function test_work_form_creates_area_and_selects_it_without_submitting_work(): void
    {
        $symposium = Symposium::factory()->create();

        Livewire::test(WorkForm::class, ['symposium' => $symposium])
            ->assertSeeHtml('type="datetime-local"')
            ->set('title', 'Trabalho inválido')
            ->set('schedule', '14:00 - 15:30')
            ->set('presenters.0.name', 'Maria Silva')
            ->call('save')
            ->assertHasErrors(['schedule']);

        Livewire::test(WorkForm::class, ['symposium' => $symposium])
            ->call('openThematicAreaModal')
            ->assertSet('thematicAreaModalOpen', true)
            ->set('thematicAreaName', 'Engenharia')
            ->call('createThematicArea')
            ->assertHasNoErrors()
            ->assertSet('thematicAreaModalOpen', false)
            ->assertSet('thematic_area_id', (string) $symposium->thematicAreas()->firstOrFail()->id);

        $this->assertDatabaseCount('works', 0);
        $this->assertDatabaseCount('thematic_areas', 1);
    }

    public function test_work_table_filters_displays_and_searches_thematic_area(): void
    {
        $symposium = Symposium::factory()->create();
        $area = app(CreateThematicArea::class)->handle($symposium, 'Saúde Pública');
        $work = Work::factory()->for($symposium)->create([
            'title' => 'Pesquisa epidemiológica',
            'thematic_area_id' => $area->id,
        ]);
        Work::factory()->for($symposium)->create(['title' => 'Sem classificação', 'thematic_area_id' => null]);

        Livewire::test(WorkTable::class, ['symposium' => $symposium])
            ->assertSee('Saúde Pública')
            ->assertSee('Pesquisa epidemiológica')
            ->set('area', (string) $area->id)
            ->assertSee('Pesquisa epidemiológica')
            ->assertDontSee('Sem classificação')
            ->set('area', '')
            ->set('search', 'Saúde Pública')
            ->assertSee('Pesquisa epidemiológica')
            ->assertDontSee('Sem classificação');

        $this->assertSame($area->id, $work->fresh()->thematic_area_id);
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

    public function test_work_form_creates_and_edits_optional_location_and_schedule(): void
    {
        $symposium = Symposium::factory()->create();

        Livewire::test(WorkForm::class, ['symposium' => $symposium])
            ->assertSeeHtml('type="datetime-local"')
            ->assertSeeHtml('id="work-type-presentation"')
            ->assertSee(WorkTypePresentation::ORAL_PRESENCIAL->label())
            ->assertSee(WorkTypePresentation::ORAL_REMOTO->label())
            ->assertSee(WorkTypePresentation::BANNER->label())
            ->set('title', 'Trabalho inválido')
            ->set('schedule', '14:00 - 15:30')
            ->set('type_presentation', 'Modalidade Inexistente')
            ->set('presenters.0.name', 'Maria Silva')
            ->call('save')
            ->assertHasErrors(['schedule', 'type_presentation']);

        Livewire::test(WorkForm::class, ['symposium' => $symposium])
            ->set('title', 'Trabalho com local e horário')
            ->set('code', 'TRB-20')
            ->set('location', 'Auditório Central')
            ->set('schedule', '2026-12-10T14:00')
            ->set('type_presentation', WorkTypePresentation::ORAL_PRESENCIAL->value)
            ->set('presenters.0.name', 'Maria Silva')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.symposia.works.index', $symposium));

        $work = $symposium->works()->where('code', 'TRB-20')->firstOrFail();
        $this->assertSame('Auditório Central', $work->location);
        $this->assertSame('2026-12-10 14:00:00', $work->schedule?->format('Y-m-d H:i:s'));
        $this->assertSame(WorkTypePresentation::ORAL_PRESENCIAL, $work->type_presentation);

        Livewire::test(WorkForm::class, ['symposium' => $symposium, 'work' => $work])
            ->assertSet('location', 'Auditório Central')
            ->assertSet('schedule', '2026-12-10T14:00')
            ->assertSet('type_presentation', WorkTypePresentation::ORAL_PRESENCIAL->value)
            ->set('location', 'Sala B-12')
            ->set('schedule', '')
            ->set('type_presentation', '')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.symposia.works.index', $symposium));

        $work->refresh();
        $this->assertSame('Sala B-12', $work->location);
        $this->assertNull($work->schedule);
        $this->assertNull($work->type_presentation);
    }

    public function test_work_table_displays_and_filters_presentation_type_including_null(): void
    {
        $symposium = Symposium::factory()->create();
        Work::factory()->for($symposium)->create([
            'title' => 'Pesquisa Oral',
            'type_presentation' => WorkTypePresentation::ORAL_PRESENCIAL,
        ]);
        Work::factory()->for($symposium)->create([
            'title' => 'Pesquisa Sem Modalidade',
            'type_presentation' => null,
        ]);

        Livewire::test(WorkTable::class, ['symposium' => $symposium])
            ->assertSee(WorkTypePresentation::ORAL_PRESENCIAL->label())
            ->assertSee('Não informada')
            ->set('presentationType', WorkTypePresentation::ORAL_PRESENCIAL->value)
            ->assertSee('Pesquisa Oral')
            ->assertDontSee('Pesquisa Sem Modalidade')
            ->set('presentationType', '__none__')
            ->assertSee('Pesquisa Sem Modalidade')
            ->assertDontSee('Pesquisa Oral');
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
