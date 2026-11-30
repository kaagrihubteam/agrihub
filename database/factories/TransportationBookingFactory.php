<?php

namespace Database\Factories;

use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransportationBooking>
 */
class TransportationBookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transportation_service_id' => TransportationService::factory(),
            'user_id' => User::factory()->state(['role' => 'user']),
            'service_date' => now()->addDays(3)->toDateString(),
            'pickup_location' => fake()->city(),
            'destination' => fake()->city(),
            'cargo_description' => fake()->sentence(),
            'estimated_load' => null,
            'customer_note' => null,
            'provider_note' => null,
            'total_price' => 1000,
            'status' => 'pending',
        ];
    }
}
