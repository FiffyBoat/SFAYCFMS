<?php

namespace Database\Factories;

use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Income>
 */
class IncomeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'income_category_id' => IncomeCategory::factory(),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'received_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'method' => fake()->randomElement(['cash', 'momo']),
            'member_id' => null,
            'donor_name' => fake()->name(),
            'reference' => fake()->unique()->bothify('INC-########'),
            'recorded_by' => User::factory(),
            'verified_by' => null,
            'verified_at' => null,
            'status' => 'pending',
            'description' => fake()->optional()->sentence(),
        ];
    }
}
