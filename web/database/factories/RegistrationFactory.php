<?php

namespace Database\Factories;

use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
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
            'title' => fake()->randomElement(['Dr', 'Prof', 'Mr', 'Ms']),
            'full_name' => fake()->name(),
            'nric_passport' => MemberProfileFactory::fakeNric(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '01'.fake()->numberBetween(0, 9).'-'.fake()->numerify('#######'),
            'institution' => fake()->randomElement(['Klinik Pergigian Sentosa', 'Hospital Kuala Lumpur', 'Fakulti Pergigian UM']),
            'mdc_registration' => (string) fake()->numberBetween(1000, 9999),
            'amount_cents' => fake()->randomElement([15000, 25000, 40000]),
            'status' => 'pending',
            'participant_type' => fake()->randomElement(['Member', 'Non-member', 'Student']),
            'meal_preference' => fake()->randomElement(['Normal', 'Vegetarian']),
            'dietary_requirements' => 'None',
        ];
    }
}
