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
        $startHour = fake()->numberBetween(0, 22);
        $time = fake()->optional()->passthrough(sprintf('%02d:%s', $startHour, fake()->randomElement(['00', '30'])));

        return [
            'title' => fake()->sentence(3),
            'time' => $time,
            'end_time' => $time ? fake()->optional()->passthrough(sprintf('%02d:%s', min(23, $startHour + fake()->numberBetween(1, 2)), fake()->randomElement(['00', '30']))) : null,
            'track_weekly' => fake()->boolean(20),
        ];
    }
}
