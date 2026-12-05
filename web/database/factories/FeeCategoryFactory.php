<?php

namespace Database\Factories;

use App\Models\FeeCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeCategory>
 */
class FeeCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conference_id' => \App\Models\Conference::factory(),
            'name' => fake()->randomElement(['MAP Member', 'Non-member', 'Student', 'Trade']),
            'amount_cents' => fake()->randomElement([15000, 25000, 40000, 60000]),
            'member_only' => false,
        ];
    }
}
