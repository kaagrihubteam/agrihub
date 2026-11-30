<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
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
            'operator_name' => null,
            'name' => fake()->words(2, true),
            'category' => fake()->randomElement(['Land preparation', 'Planting', 'Crop care']),
            'description' => fake()->sentence(),
            'location' => fake()->city(),
            'daily_rate' => fake()->randomFloat(2, 20, 250),
            'image' => null,
            'is_available' => true,
        ];
    }
}
