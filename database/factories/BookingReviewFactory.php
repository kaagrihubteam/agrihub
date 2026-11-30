<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingReview>
 */
class BookingReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->state(['status' => 'completed']),
            'reviewer_id' => User::factory()->state(['role' => 'user']),
            'reviewed_user_id' => User::factory()->state(['role' => 'provider']),
            'reviewer_role' => 'user',
            'rating' => fake()->numberBetween(1, 5),
            'review' => fake()->sentence(),
        ];
    }
}
