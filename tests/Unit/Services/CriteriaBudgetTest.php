<?php

namespace Tests\Unit\Services;

use App\Models\Criterion;
use App\Models\Symposium;
use App\Rules\WithinCriteriaBudget;
use App\Services\Criteria\CriteriaBudget;
use App\Support\Decimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CriteriaBudgetTest extends TestCase
{
    use RefreshDatabase;

    private CriteriaBudget $budget;

    protected function setUp(): void
    {
        parent::setUp();

        $this->budget = new CriteriaBudget;
    }

    public function test_empty_symposium_has_zero_allocated_and_full_remaining_budget(): void
    {
        $symposium = Symposium::factory()->create();

        $this->assertTrue($this->budget->allocated($symposium)->isEqualTo('0.00'));
        $this->assertTrue($this->budget->remaining($symposium)->isEqualTo('10.00'));
        $this->assertFalse($this->budget->isComplete($symposium));
        $this->assertSame(1, $this->budget->nextDisplayOrder($symposium));
    }

    public function test_criteria_summing_ten_completes_budget_and_blocks_extra_points(): void
    {
        $symposium = Symposium::factory()->create();

        Criterion::factory()->create(['symposium_id' => $symposium->id, 'max_score' => '2.00', 'display_order' => 1]);
        Criterion::factory()->create(['symposium_id' => $symposium->id, 'max_score' => '3.00', 'display_order' => 2]);
        Criterion::factory()->create(['symposium_id' => $symposium->id, 'max_score' => '3.00', 'display_order' => 3]);
        Criterion::factory()->create(['symposium_id' => $symposium->id, 'max_score' => '2.00', 'display_order' => 4]);

        $this->assertTrue($this->budget->allocated($symposium)->isEqualTo('10.00'));
        $this->assertTrue($this->budget->remaining($symposium)->isEqualTo('0.00'));
        $this->assertTrue($this->budget->isComplete($symposium));
        $this->assertSame(5, $this->budget->nextDisplayOrder($symposium));

        $this->assertFalse($this->budget->canAllocate($symposium, Decimal::parse('0.01')));
        $this->assertFalse($this->budget->canAllocate($symposium, Decimal::parse('0.00')));
    }

    public function test_editing_criterion_ignores_its_own_previous_max_score(): void
    {
        $symposium = Symposium::factory()->create();

        $first = Criterion::factory()->create(['symposium_id' => $symposium->id, 'max_score' => '4.00', 'display_order' => 1]);
        Criterion::factory()->create(['symposium_id' => $symposium->id, 'max_score' => '5.00', 'display_order' => 2]);

        $this->assertTrue($this->budget->remaining($symposium, $first->id)->isEqualTo('5.00'));
        $this->assertTrue($this->budget->canAllocate($symposium, Decimal::parse('5.00'), $first->id));
        $this->assertFalse($this->budget->canAllocate($symposium, Decimal::parse('5.01'), $first->id));
    }

    public function test_budget_is_isolated_per_symposium(): void
    {
        $symposiumA = Symposium::factory()->create();
        $symposiumB = Symposium::factory()->create();

        Criterion::factory()->create(['symposium_id' => $symposiumA->id, 'max_score' => '8.00']);
        Criterion::factory()->create(['symposium_id' => $symposiumB->id, 'max_score' => '3.00']);

        $this->assertTrue($this->budget->allocated($symposiumA)->isEqualTo('8.00'));
        $this->assertTrue($this->budget->remaining($symposiumA)->isEqualTo('2.00'));
        $this->assertTrue($this->budget->allocated($symposiumB)->isEqualTo('3.00'));
        $this->assertTrue($this->budget->remaining($symposiumB)->isEqualTo('7.00'));
    }

    public function test_within_criteria_budget_validation_rule(): void
    {
        $symposium = Symposium::factory()->create();
        $existing = Criterion::factory()->create([
            'symposium_id' => $symposium->id,
            'max_score' => '7.50',
            'display_order' => 1,
        ]);

        $passesWithComma = Validator::make(
            ['max_score' => '2,50'],
            ['max_score' => [new WithinCriteriaBudget($symposium)]],
        );
        $this->assertFalse($passesWithComma->fails());

        $failsOverflow = Validator::make(
            ['max_score' => '2.51'],
            ['max_score' => [new WithinCriteriaBudget($symposium)]],
        );
        $this->assertTrue($failsOverflow->fails());
        $this->assertSame(
            'A soma dos critérios não pode ultrapassar 10,00. Saldo disponível: 2,50.',
            $failsOverflow->errors()->first('max_score'),
        );

        $failsZero = Validator::make(
            ['max_score' => '0.00'],
            ['max_score' => [new WithinCriteriaBudget($symposium)]],
        );
        $this->assertTrue($failsZero->fails());

        $failsAboveTen = Validator::make(
            ['max_score' => '10.01'],
            ['max_score' => [new WithinCriteriaBudget($symposium)]],
        );
        $this->assertTrue($failsAboveTen->fails());

        $failsFormat = Validator::make(
            ['max_score' => '1.234'],
            ['max_score' => [new WithinCriteriaBudget($symposium)]],
        );
        $this->assertTrue($failsFormat->fails());

        $passesEditing = Validator::make(
            ['max_score' => '10,00'],
            ['max_score' => [new WithinCriteriaBudget($symposium, $existing->id)]],
        );
        $this->assertFalse($passesEditing->fails());
    }
}
