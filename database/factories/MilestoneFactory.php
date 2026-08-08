<?php

namespace Database\Factories;

use App\Enums\MilestoneStatus;
use App\Models\Milestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'target_date' => fake()->optional()->dateTimeBetween('now', '+3 months'),
            'target_time' => fake()->optional()->passthrough(sprintf('%02d:%s', fake()->numberBetween(0, 23), fake()->randomElement(['00', '30']))),
            'status' => fake()->randomElement(MilestoneStatus::cases()),
        ];
    }
}
