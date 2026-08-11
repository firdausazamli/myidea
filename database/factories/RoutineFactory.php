<?php

namespace Database\Factories;

use App\Models\Routine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Routine>
 */
class RoutineFactory extends Factory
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
            'time' => fake()->optional()->passthrough(sprintf('%02d:%s', fake()->numberBetween(0, 23), fake()->randomElement(['00', '30']))),
        ];
    }
}
