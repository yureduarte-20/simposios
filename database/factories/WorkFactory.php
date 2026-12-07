<?php

namespace Database\Factories;

use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Work>
 */
class WorkFactory extends Factory
{
    protected $model = Work::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'symposium_id' => Symposium::factory(),
            'code' => 'TRB-'.fake()->unique()->numerify('###'),
            'title' => fake()->sentence(6),
            'thematic_area' => fake()->optional()->words(2, true),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Work $work): void {
            if (! $work->presenters()->exists()) {
                Presenter::factory()->main()->for($work)->create();
            }
        });
    }
}
