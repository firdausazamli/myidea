<?php

namespace Database\Factories;

use App\Models\Learning;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Learning>
 */
class LearningFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'note' => fake()->optional()->paragraph(),
            'source' => fake()->optional()->words(3, true),
            'learned_on' => fake()->optional()->date(),
        ];
    }
}
