<?php

namespace App\Notifications;

use App\Models\BookingReview;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class BookingReviewReceived extends Notification
{
    public function __construct(
        public BookingReview $review,
        public User $reviewer,
        public string $bookingLabel,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_review_id' => $this->review->id,
            'reviewer_name' => $this->reviewer->name,
            'reviewer_role' => $this->review->reviewer_role === 'user' ? 'Farmer' : 'Provider',
            'rating' => (int) $this->review->rating,
            'review' => Str::limit($this->review->review, 120),
            'booking_label' => $this->bookingLabel,
        ];
    }
}
