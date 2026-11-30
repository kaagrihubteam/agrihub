<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\EquipmentReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentReview>
 */
class EquipmentReviewFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(static function (EquipmentReview $review): void {
            $booking = $review->booking;
            $review->update([
                'equipment_id' => $booking->equipment_id,
                'reviewer_id' => $booking->user_id,
            ]);
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->state(['status' => 'completed']),
            'equipment_id' => Equipment::factory(),
            'reviewer_id' => User::factory()->state(['role' => 'user']),
            'rating' => fake()->numberBetween(1, 5),
            'review' => fake()->optional()->sentence(),
        ];
    }
}
