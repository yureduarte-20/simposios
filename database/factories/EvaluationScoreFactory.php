<?php

namespace Database\Factories;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluationScore>
 */
class EvaluationScoreFactory extends Factory
{
    protected $model = EvaluationScore::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'criterion_id' => Criterion::factory(),
            'score' => '2.00',
        ];
    }
}
