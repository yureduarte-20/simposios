<?php

namespace Tests\Feature\Domain;

use App\Enums\WorkTypePresentation;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\ThematicArea;
use App\Models\Work;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_work_generates_unique_valid_uuid_v4(): void
    {
        $symposium = Symposium::factory()->create();

        $area = ThematicArea::query()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Educação',
            'normalized_name' => 'educação',
        ]);
        $first = Work::create([
            'symposium_id' => $symposium->id,
            'code' => 'TRB-001',
            'title' => 'Análise de Dados Educacionais',
            'thematic_area_id' => $area->id,
        ]);

        $second = Work::create([
            'symposium_id' => $symposium->id,
            'code' => 'TRB-002',
            'title' => 'Sensoriamento Remoto na Amazônia',
        ]);

        $this->assertTrue(Str::isUuid($first->uuid));
        $this->assertTrue(Str::isUuid($second->uuid));
        $this->assertNotSame($first->uuid, $second->uuid);
        $this->assertSame('id', $first->getRouteKeyName());
        $this->assertTrue($first->symposium->is($symposium));
        $this->assertTrue($first->thematicArea->is($area));
    }

    public function test_uuid_is_immutable_on_update_and_protected_from_mass_assignment(): void
    {
        $symposium = Symposium::factory()->create();
        $fakeUuid = (string) Str::uuid();

        $work = Work::create([
            'symposium_id' => $symposium->id,
            'uuid' => $fakeUuid,
            'code' => 'TRB-010',
            'title' => 'Título Original',
        ]);

        $originalUuid = $work->uuid;
        $this->assertNotSame($fakeUuid, $originalUuid);

        $work->update([
            'title' => 'Título Atualizado',
            'code' => 'TRB-011',
        ]);
        $this->assertSame($originalUuid, $work->fresh()->uuid);

        $work->forceFill(['uuid' => (string) Str::uuid()])->save();
        $this->assertSame($originalUuid, $work->fresh()->uuid);
    }

    public function test_code_must_be_unique_per_symposium_but_can_repeat_across_symposia(): void
    {
        $symposiumA = Symposium::factory()->create();
        $symposiumB = Symposium::factory()->create();

        Work::factory()->create([
            'symposium_id' => $symposiumA->id,
            'code' => 'TRB-100',
        ]);

        $otherSymposiumWork = Work::factory()->create([
            'symposium_id' => $symposiumB->id,
            'code' => 'TRB-100',
        ]);

        $this->assertSame('TRB-100', $otherSymposiumWork->code);

        $this->expectException(QueryException::class);

        Work::factory()->create([
            'symposium_id' => $symposiumA->id,
            'code' => 'TRB-100',
        ]);
    }

    public function test_main_presenter_and_presenter_names_put_main_first(): void
    {
        $work = Work::factory()
            ->has(Presenter::factory()->state(['name' => 'Ana Coapresentadora', 'is_main' => false]))
            ->has(Presenter::factory()->main()->state(['name' => 'Carlos Principal']))
            ->has(Presenter::factory()->state(['name' => 'Bruno Coapresentador', 'is_main' => false]))
            ->create();

        $this->assertNotNull($work->mainPresenter);
        $this->assertSame('Carlos Principal', $work->mainPresenter->name);
        $this->assertSame(
            'Carlos Principal, Ana Coapresentadora, Bruno Coapresentador',
            $work->presenter_names,
        );
    }

    public function test_work_factory_creates_a_main_presenter_by_default(): void
    {
        $work = Work::factory()->create();

        $this->assertCount(1, $work->presenters);
        $this->assertNotNull($work->mainPresenter);
        $this->assertTrue($work->mainPresenter->is_main);
    }

    public function test_deleting_work_or_symposium_cascades_to_presenters_and_works(): void
    {
        $symposium = Symposium::factory()->create();
        $workA = Work::factory()
            ->for($symposium)
            ->has(Presenter::factory()->main())
            ->has(Presenter::factory())
            ->create();
        $workB = Work::factory()->for($symposium)->create();

        $this->assertDatabaseCount('works', 2);
        $this->assertDatabaseCount('presenters', 3);

        $workA->delete();

        $this->assertDatabaseCount('works', 1);
        $this->assertDatabaseCount('presenters', 1);
        $this->assertTrue($symposium->works()->first()->is($workB));

        $symposium->delete();

        $this->assertDatabaseCount('works', 0);
        $this->assertDatabaseCount('presenters', 0);
    }

    public function test_type_presentation_is_cast_to_enum_and_allows_null(): void
    {
        $work = Work::factory()->create([
            'type_presentation' => WorkTypePresentation::ORAL_REMOTO,
        ]);

        $fresh = $work->fresh();

        $this->assertSame(WorkTypePresentation::ORAL_REMOTO, $fresh->type_presentation);
        $this->assertSame('Apresentação oral remota', $fresh->normalizedPresentationType());

        $workWithoutType = Work::factory()->create(['type_presentation' => null]);

        $this->assertNull($workWithoutType->fresh()->type_presentation);
        $this->assertNull($workWithoutType->fresh()->normalizedPresentationType());
    }
}
