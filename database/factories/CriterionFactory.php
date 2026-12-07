<?php

namespace Database\Factories;

use App\Models\Criterion;
use App\Models\Symposium;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Criterion>
 */
class CriterionFactory extends Factory
{
    protected $model = Criterion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'symposium_id' => Symposium::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'max_score' => '2.50',
            'display_order' => 1,
        ];
    }
}
