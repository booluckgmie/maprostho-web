<?php

namespace Database\Factories;

use App\Models\Qualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Qualification>
 */
class QualificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_profile_id' => \App\Models\MemberProfile::factory(),
            'certificate' => fake()->randomElement(['BDS', 'MClinDent (Prosthodontics)', 'DClinDent', 'PhD']),
            'university' => fake()->randomElement(['Universiti Malaya', 'UKM', 'UiTM', 'University of Melbourne']),
            'graduation_year' => fake()->numberBetween(1995, 2023),
            'sort_order' => 0,
        ];
    }
}
