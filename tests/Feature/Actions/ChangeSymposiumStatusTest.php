<?php

namespace Tests\Feature\Actions;

use App\Actions\Symposia\ChangeSymposiumStatus;
use App\Enums\SymposiumStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Criterion;
use App\Models\Symposium;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChangeSymposiumStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_activates_with_exact_budget_and_can_close_active_symposium(): void
    {
        $symposium = Symposium::factory()->create();
        Criterion::factory()->for($symposium)->create(['max_score' => '9.99']);

        try {
            app(ChangeSymposiumStatus::class)->handle($symposium, SymposiumStatus::Active);
            $this->fail('A ativação deveria ser rejeitada.');
        } catch (InvalidStatusTransitionException $exception) {
            $this->assertSame('Os critérios precisam somar exatamente 10,00 para ativar o simpósio. Soma atual: 9,99.', $exception->getMessage());
        }
        $this->assertSame(SymposiumStatus::Draft, $symposium->fresh()->status);

        Criterion::query()->where('symposium_id', $symposium->id)->update(['max_score' => '10.00']);
        app(ChangeSymposiumStatus::class)->handle($symposium, SymposiumStatus::Active);
        $this->assertSame(SymposiumStatus::Active, $symposium->fresh()->status);

        app(ChangeSymposiumStatus::class)->handle($symposium, SymposiumStatus::Closed);
        $this->assertSame(SymposiumStatus::Closed, $symposium->fresh()->status);
    }

    public function test_activation_with_zero_criteria_fails_and_keeps_draft_status(): void
    {
        $symposium = Symposium::factory()->create();

        try {
            app(ChangeSymposiumStatus::class)->handle($symposium, SymposiumStatus::Active);
            $this->fail('A ativação deveria ser rejeitada.');
        } catch (InvalidStatusTransitionException $exception) {
            $this->assertSame('Os critérios precisam somar exatamente 10,00 para ativar o simpósio. Soma atual: 0,00.', $exception->getMessage());
        }

        $this->assertSame(SymposiumStatus::Draft, $symposium->fresh()->status);
    }

    public function test_rejects_all_unsupported_transitions(): void
    {
        $draft = Symposium::factory()->create();
        $active = Symposium::factory()->active()->create();
        $closed = Symposium::factory()->closed()->create();

        foreach ([[$draft, SymposiumStatus::Closed], [$active, SymposiumStatus::Draft], [$closed, SymposiumStatus::Active]] as [$symposium, $target]) {
            try {
                app(ChangeSymposiumStatus::class)->handle($symposium, $target);
                $this->fail('A transição deveria ser rejeitada.');
            } catch (InvalidStatusTransitionException $exception) {
                $this->assertSame('Transição de status não permitida.', $exception->getMessage());
            }
        }
    }
}
