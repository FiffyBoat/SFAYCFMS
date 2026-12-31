<?php

namespace Database\Factories;

use App\Models\FinancialSummary;
use App\Models\FinancialYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialSummary>
 */
class FinancialSummaryFactory extends Factory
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
            'period_start' => '2026-01-01',
            'period_end' => '2026-12-31',
            'version' => 1,
            'snapshot_data' => ['income' => 1000, 'expenses' => 500],
            'status' => 'draft',
            'published_at' => null,
        ];
    }
}
