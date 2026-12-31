<?php

namespace Database\Factories;

use App\Models\FinancialYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialYear>
 */
class FinancialYearFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 year', 'now')->setDate((int) now()->format('Y'), 1, 1);
        $nextYear = (clone $startDate)->modify('+1 year');
        $endDate = (clone $startDate)->modify('+1 year -1 day');

        return [
            'name' => $startDate->format('Y').'/'.$nextYear->format('Y'),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'is_active' => false,
        ];
    }
}
