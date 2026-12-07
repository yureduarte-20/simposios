<?php

namespace Database\Factories;

use App\Models\Presenter;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presenter>
 */
class PresenterFactory extends Factory
{
    protected $model = Presenter::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_id' => Work::factory(),
            'name' => fake()->name(),
            'email' => fake()->optional()->safeEmail(),
            'institution' => fake()->optional()->company(),
            'is_main' => false,
        ];
    }

    public function main(): static
    {
        return $this->state(fn (): array => [
            'is_main' => true,
        ]);
    }
}
