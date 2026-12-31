<?php

namespace Database\Factories;

use App\Models\AccountingPeriod;
use App\Models\FinancialYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountingPeriod>
 */
class AccountingPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periodStart = fake()->dateTimeBetween('-6 months', 'now')->modify('first day of this month');

        return [
            'financial_year_id' => FinancialYear::factory(),
            'period_start' => $periodStart->format('Y-m-d'),
            'period_end' => (clone $periodStart)->modify('last day of this month')->format('Y-m-d'),
            'is_closed' => false,
        ];
    }
}
