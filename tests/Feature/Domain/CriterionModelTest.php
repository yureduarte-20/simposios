<?php

namespace Tests\Feature\Domain;

use App\Models\Criterion;
use App\Models\Symposium;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriterionModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_max_score_is_cast_to_big_decimal_with_scale_two(): void
    {
        $symposium = Symposium::factory()->create();

        $criterion = Criterion::create([
            'symposium_id' => $symposium->id,
            'name' => 'Coerência',
            'description' => 'Clareza estrutural do trabalho.',
            'max_score' => '2,5',
            'display_order' => 1,
        ]);

        $fresh = $criterion->fresh();

        $this->assertNotNull($fresh);
        $this->assertInstanceOf(BigDecimal::class, $fresh->max_score);
        $this->assertSame(2, $fresh->max_score->getScale());
        $this->assertSame('2.50', $fresh->max_score->toString());
        $this->assertTrue($fresh->symposium->is($symposium));
    }

    public function test_symposium_criteria_relation_orders_by_display_order(): void
    {
        $symposium = Symposium::factory()->create();

        $third = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Metodologia',
            'display_order' => 3,
        ]);
        $first = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Coerência',
            'display_order' => 1,
        ]);
        $second = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'name' => 'Domínio no Assunto',
            'display_order' => 2,
        ]);

        $orderedIds = $symposium->criteria()->pluck('id')->all();

        $this->assertSame([$first->id, $second->id, $third->id], $orderedIds);
    }

    public function test_deleting_symposium_cascades_to_criteria(): void
    {
        $symposium = Symposium::factory()->create();
        Criterion::factory()->count(3)->create(['symposium_id' => $symposium->id]);

        $this->assertDatabaseCount('criteria', 3);

        $symposium->delete();

        $this->assertDatabaseCount('criteria', 0);
    }
}
