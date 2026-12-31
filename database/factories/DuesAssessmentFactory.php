<?php

namespace Database\Factories;

use App\Models\DuesAssessment;
use App\Models\FinancialYear;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DuesAssessment>
 */
class DuesAssessmentFactory extends Factory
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
            'member_id' => Member::factory(),
            'financial_year_id' => FinancialYear::factory(),
            'period_start' => $periodStart->format('Y-m-d'),
            'assessment_type' => 'dues',
            'description' => null,
            'amount_due' => fake()->randomFloat(2, 10, 200),
            'status' => 'unpaid',
        ];
    }
}
