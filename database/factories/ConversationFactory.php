<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => User::factory()->state(['role' => 'user']),
            'provider_id' => User::factory()->state(['role' => 'provider']),
            'equipment_id' => Equipment::factory(),
        ];
    }
}
