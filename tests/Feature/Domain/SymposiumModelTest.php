<?php

namespace Tests\Feature\Domain;

use App\Enums\SymposiumStatus;
use App\Models\Symposium;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SymposiumModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_symposium_defaults_to_draft_and_casts_dates_and_status(): void
    {
        $symposium = Symposium::create([
            'name' => 'Simpósio de Computação',
            'edition' => '2026',
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-12',
            'description' => 'Evento anual',
        ]);

        $fresh = $symposium->fresh();

        $this->assertNotNull($fresh);
        $this->assertSame(SymposiumStatus::Draft, $fresh->status);
        $this->assertInstanceOf(CarbonInterface::class, $fresh->start_date);
        $this->assertInstanceOf(CarbonInterface::class, $fresh->end_date);
        $this->assertSame('2026-10-10', $fresh->start_date->toDateString());
        $this->assertSame('2026-10-12', $fresh->end_date->toDateString());
    }

    public function test_status_is_guarded_against_mass_assignment(): void
    {
        $symposium = Symposium::create([
            'name' => 'Simpósio Protegido',
            'edition' => 'XII Edição',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-03',
            'status' => 'active',
        ]);

        $this->assertSame(SymposiumStatus::Draft, $symposium->fresh()->status);
    }

    public function test_factory_states_and_query_scopes_filter_correctly(): void
    {
        $draft = Symposium::factory()->create();
        $active = Symposium::factory()->active()->create();
        $closed = Symposium::factory()->closed()->create();

        $this->assertSame(SymposiumStatus::Draft, $draft->status);
        $this->assertSame(SymposiumStatus::Active, $active->status);
        $this->assertSame(SymposiumStatus::Closed, $closed->status);

        $activeResults = Symposium::active()->get();
        $this->assertCount(1, $activeResults);
        $this->assertTrue($activeResults->first()->is($active));

        $closedResults = Symposium::withStatus(SymposiumStatus::Closed)->get();
        $this->assertCount(1, $closedResults);
        $this->assertTrue($closedResults->first()->is($closed));
    }
}
