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
        return [
            'name' => fake()->sentence(3),
            'event_date' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'status' => 'planned',
            'description' => fake()->optional()->sentence(),
        ];
    }
}
