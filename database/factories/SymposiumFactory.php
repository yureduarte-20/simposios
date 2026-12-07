<?php

namespace Database\Factories;

use App\Enums\SymposiumStatus;
use App\Models\Symposium;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Symposium>
 */
class SymposiumFactory extends Factory
{
    protected $model = Symposium::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('now', '+1 month');
        $endDate = (clone $startDate)->modify('+'.fake()->numberBetween(0, 5).' days');

        return [
            'name' => 'Simpósio de '.fake()->words(3, true),
            'edition' => (string) fake()->year(),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'description' => fake()->optional()->sentence(),
            'status' => SymposiumStatus::Draft,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => SymposiumStatus::Active,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'status' => SymposiumStatus::Closed,
        ]);
    }
}
