<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);
        $start = now()->addDays(fake()->numberBetween(10, 200));

        return [
            'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'body' => '<p>'.implode('</p><p>', fake()->paragraphs(2)).'</p>',
            'venue' => fake()->randomElement(['Kuala Lumpur', 'Penang', 'Johor Bahru', 'Kota Kinabalu']),
            'starts_on' => $start->toDateString(),
            'ends_on' => $start->copy()->addDays(fake()->numberBetween(0, 2))->toDateString(),
            'status' => 'published',
        ];
    }
}
