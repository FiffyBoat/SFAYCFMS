<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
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
            'member_id' => Member::factory(),
            'payment_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'amount' => fake()->randomFloat(2, 10, 500),
            'method' => fake()->randomElement(['cash', 'momo']),
            'reference' => fake()->unique()->bothify('PAY-########'),
            'recorded_by' => User::factory(),
            'verified_by' => null,
            'verified_at' => null,
            'status' => 'pending',
        ];
    }
}
