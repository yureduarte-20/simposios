<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_id' => Work::factory(),
            'evaluator_id' => function (): int {
                Role::firstOrCreate(['name' => 'evaluator', 'guard_name' => 'web']);

                $evaluator = User::factory()->create();
                $evaluator->assignRole('evaluator');

                return $evaluator->id;
            },
            'is_self_assigned' => false,
        ];
    }

    public function selfAssigned(): static
    {
        return $this->state(['is_self_assigned' => true]);
    }
}
