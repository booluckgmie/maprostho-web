<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'provider' => 'billplz',
            'provider_bill_id' => fake()->unique()->bothify('????????'),
            'amount_cents' => fake()->randomElement([5000, 10000, 15000, 30000]),
            'currency' => 'MYR',
            'status' => \App\Models\Payment::PENDING,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => \App\Models\Payment::PAID,
            'paid_at' => now(),
            'callback_verified_at' => now(),
        ]);
    }
}
