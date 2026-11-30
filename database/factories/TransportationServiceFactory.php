<?php

namespace Database\Factories;

use App\Models\TransportationService;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransportationService>
 */
class TransportationServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_id' => User::factory()->state(['role' => 'provider']),
            'name' => fake()->words(2, true).' transport',
            'vehicle_type' => fake()->randomElement(['Cargo truck', 'Pickup', 'Farm trailer']),
            'capacity' => fake()->randomElement(['1 ton cargo', '10 passengers', '2 ton cargo']),
            'description' => fake()->sentence(),
            'service_area' => fake()->city(),
            'rate_per_day' => fake()->randomFloat(2, 100, 5000),
            'is_available' => true,
        ];
    }
}
