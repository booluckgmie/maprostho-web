<?php

namespace Database\Factories;

use App\Models\Conference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conference>
 */
class ConferenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2018, 2040);

        return [
            'slug' => "agm-{$year}",
            'year' => $year,
            'name' => "MAP Annual General Meeting & Scientific Conference {$year}",
            'starts_on' => "{$year}-08-15",
            'ends_on' => "{$year}-08-17",
            'venue' => fake()->randomElement(['Kuala Lumpur Convention Centre', 'Shah Alam Convention Centre', 'Penang International Convention Centre']),
            'status' => 'open',
            'registration_closes_at' => now()->addMonths(2),
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => 'closed', 'registration_closes_at' => now()->subDay()]);
    }
}
