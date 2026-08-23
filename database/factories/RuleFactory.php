<?php

namespace Database\Factories;

use App\Enums\RuleKind;
use App\Models\Rule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rule>
 */
class RuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(5),
            'kind' => fake()->randomElement(RuleKind::cases()),
        ];
    }

    /**
     * A rule stating something that must always happen.
     */
    public function always(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => RuleKind::Always]);
    }

    /**
     * A rule stating something that must never happen.
     */
    public function never(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => RuleKind::Never]);
    }
}
