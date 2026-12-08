<?php

namespace Tests\Feature\Seeders;

use App\Enums\SymposiumStatus;
use App\Models\Assignment;
use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\User;
use App\Models\Work;
use App\Support\Decimal;
use Database\Seeders\DemoSymposiumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSymposiumSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_is_local_only_and_idempotent(): void
    {
        app()->detectEnvironment(fn () => 'local');
        $seeder = app(DemoSymposiumSeeder::class);
        $seeder->run();
        $counts = $this->demoCounts();
        $seeder->run();

        $this->assertSame($counts, $this->demoCounts());
        $this->assertSame(3, Symposium::query()->where('name', 'like', 'Simpósio Demonstrativo%')->count());
        $active = Symposium::query()->where('name', 'Simpósio Demonstrativo de Pesquisa')->firstOrFail();
        $this->assertSame(SymposiumStatus::Active, $active->status);
        $this->assertSame(['2.00', '3.00', '3.00', '2.00'], $active->criteria->pluck('max_score')->map(fn ($score) => $score->toString())->all());
        $this->assertSame(12, Work::query()->whereHas('symposium', fn ($query) => $query->where('name', 'Simpósio Demonstrativo de Pesquisa'))->count());
        $assignmentCounts = $active->works()->withCount('evaluators')->get()->pluck('evaluators_count');
        $this->assertCount(12, $assignmentCounts);
        foreach ($assignmentCounts as $assignmentCount) {
            $this->assertContains($assignmentCount, [2, 3]);
        }
        $this->assertGreaterThan(0, Assignment::query()->whereHas('work.symposium', fn ($query) => $query->where('name', 'Simpósio Demonstrativo de Pesquisa'))->whereDoesntHave('evaluation')->count());
        foreach (Evaluation::query()->whereHas('assignment.work.symposium', fn ($query) => $query->where('name', 'Simpósio Demonstrativo de Pesquisa'))->with('scores')->get() as $evaluation) {
            $this->assertTrue(Decimal::sum($evaluation->scores->pluck('score'))->isEqualTo($evaluation->total_score));
        }
        $this->assertSame(4, User::query()->evaluators()->active()->where('email', 'like', 'avaliador.demo%@simposio.local')->count());
        $this->assertSame(1, User::query()->evaluators()->where('email', 'avaliador.demo05@simposio.local')->where('is_active', false)->count());
        $draft = Symposium::query()->where('name', 'Simpósio Demonstrativo em Planejamento')->firstOrFail();
        $this->assertSame(SymposiumStatus::Draft, $draft->status);
        $this->assertSame(1, $draft->criteria()->count());
        $closed = Symposium::query()->where('name', 'Simpósio Demonstrativo Encerrado')->firstOrFail();
        $this->assertSame(SymposiumStatus::Closed, $closed->status);
        $this->assertSame(3, $closed->works()->count());
        $this->assertSame(6, Evaluation::query()->whereHas('assignment.work', fn ($query) => $query->where('symposium_id', $closed->id))->count());
        $this->assertGreaterThan(0, EvaluationScore::query()->count());
        $this->assertGreaterThan(0, Presenter::query()->count());
    }

    public function test_demo_seeder_does_not_write_outside_local_environment(): void
    {
        app()->detectEnvironment(fn () => 'testing');

        app(DemoSymposiumSeeder::class)->run();

        $this->assertDatabaseCount('symposia', 0);
        $this->assertDatabaseCount('users', 0);
    }

    /** @return array<string, int> */
    private function demoCounts(): array
    {
        return [
            'symposia' => Symposium::query()->where('name', 'like', 'Simpósio Demonstrativo%')->count(),
            'criteria' => Criterion::query()->whereHas('symposium', fn ($query) => $query->where('name', 'like', 'Simpósio Demonstrativo%'))->count(),
            'works' => Work::query()->whereHas('symposium', fn ($query) => $query->where('name', 'like', 'Simpósio Demonstrativo%'))->count(),
            'presenters' => Presenter::query()->whereHas('work.symposium', fn ($query) => $query->where('name', 'like', 'Simpósio Demonstrativo%'))->count(),
            'assignments' => Assignment::query()->whereHas('work.symposium', fn ($query) => $query->where('name', 'like', 'Simpósio Demonstrativo%'))->count(),
            'evaluations' => Evaluation::query()->whereHas('assignment.work.symposium', fn ($query) => $query->where('name', 'like', 'Simpósio Demonstrativo%'))->count(),
            'scores' => EvaluationScore::query()->whereHas('evaluation.assignment.work.symposium', fn ($query) => $query->where('name', 'like', 'Simpósio Demonstrativo%'))->count(),
            'evaluators' => User::query()->evaluators()->where('email', 'like', 'avaliador.demo%@simposio.local')->count(),
        ];
    }
}
