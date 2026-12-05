<?php

namespace Database\Factories;

use App\Models\RegistrationAttendee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistrationAttendee>
 */
class RegistrationAttendeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_id' => \App\Models\Registration::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'sort_order' => 0,
        ];
    }
}
