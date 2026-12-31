<?php

namespace Database\Factories;

use App\Models\DuesAssessment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAllocation>
 */
class PaymentAllocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'dues_assessment_id' => DuesAssessment::factory(),
            'amount' => fake()->randomFloat(2, 10, 200),
        ];
    }
}
