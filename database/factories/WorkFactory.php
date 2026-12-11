<?php

namespace Database\Factories;

use App\Enums\WorkStatus;
use App\Models\Presenter;
use App\Models\Symposium;
use App\Models\ThematicArea;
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
            'location' => null,
            'schedule' => null,
            'type_presentation' => null,
            'status' => WorkStatus::Active->value,
        ];
    }

    public function absent(): static
    {
        return $this->state(['status' => WorkStatus::Absent->value]);
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Work $work): void {
            $area = ThematicArea::query()->firstOrCreate(
                ['symposium_id' => $work->symposium_id, 'normalized_name' => 'área de demonstração'],
                ['name' => 'Área de demonstração'],
            );
            if (! array_key_exists('thematic_area_id', $work->getAttributes())) {
                $work->thematic_area_id = $area->id;
            }
        })->afterCreating(function (Work $work): void {
            if (! $work->presenters()->exists()) {
                Presenter::factory()->main()->for($work)->create();
            }
        });
    }
}
