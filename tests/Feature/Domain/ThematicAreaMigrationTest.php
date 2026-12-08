<?php

namespace Tests\Feature\Domain;

use App\Actions\ThematicAreas\BackfillThematicAreas;
use App\Models\Symposium;
use App\Models\ThematicArea;
use App\Models\Work;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ThematicAreaMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_work_areas_are_backfilled_per_symposium_and_normalized(): void
    {
        $symposium = Symposium::factory()->create();
        $otherSymposium = Symposium::factory()->create();
        $first = Work::factory()->for($symposium)->create(['thematic_area_id' => null]);
        $second = Work::factory()->for($symposium)->create(['thematic_area_id' => null]);
        $third = Work::factory()->for($otherSymposium)->create(['thematic_area_id' => null]);

        Schema::table('works', function (Blueprint $table): void {
            $table->string('thematic_area', 150)->nullable();
        });
        DB::table('works')->where('id', $first->id)->update(['thematic_area' => '  EDUCAÇÃO   ']);
        DB::table('works')->where('id', $second->id)->update(['thematic_area' => 'educação']);
        DB::table('works')->where('id', $third->id)->update(['thematic_area' => 'Educação']);

        app(BackfillThematicAreas::class)->handle();

        $first->refresh();
        $second->refresh();
        $third->refresh();
        $this->assertSame($first->thematic_area_id, $second->thematic_area_id);
        $this->assertNotSame($first->thematic_area_id, $third->thematic_area_id);
        $this->assertSame('EDUCAÇÃO', $first->thematicArea->name);
        $this->assertSame('educação', $first->thematicArea->normalized_name);
        $this->assertSame(2, ThematicArea::query()->whereIn('normalized_name', ['educação'])->count());
    }
}
