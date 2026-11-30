<?php

namespace App\Models;

use Database\Factories\BookingReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingReview extends Model
{
    /** @use HasFactory<BookingReviewFactory> */
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'transportation_booking_id',
        'reviewer_id',
        'reviewed_user_id',
        'reviewer_role',
        'rating',
        'review',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function transportationBooking(): BelongsTo
    {
        return $this->belongsTo(TransportationBooking::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_user_id');
    }
}
