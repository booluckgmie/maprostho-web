<?php

namespace Database\Factories;

use App\Models\Membership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-2 years', 'now');

        return [
            'user_id' => \App\Models\User::factory(),
            'period_start' => $start->format('Y-m-d'),
            'period_end' => (clone $start)->modify('+1 year')->format('Y-m-d'),
            'status' => 'active',
        ];
    }
}
