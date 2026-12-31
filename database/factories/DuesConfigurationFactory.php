<?php

namespace Database\Factories;

use App\Models\DuesConfiguration;
use App\Models\FinancialYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DuesConfiguration>
 */
class DuesConfigurationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'financial_year_id' => FinancialYear::factory(),
            'amount' => fake()->randomFloat(2, 10, 200),
            'effective_from' => now()->startOfYear()->format('Y-m-d'),
            'effective_to' => null,
        ];
    }
}
