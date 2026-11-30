<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role',
    'contact_number',
    'address',
    'notifications_enabled',
    'preferred_language',
    'profile_photo_path',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notifications_enabled' => 'boolean',
        ];
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'provider_id');
    }

    public function transportationServices(): HasMany
    {
        return $this->hasMany(TransportationService::class, 'provider_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function transportationBookings(): HasMany
    {
        return $this->hasMany(TransportationBooking::class);
    }

    public function bookingReviewsWritten(): HasMany
    {
        return $this->hasMany(BookingReview::class, 'reviewer_id');
    }

    public function bookingReviewsReceived(): HasMany
    {
        return $this->hasMany(BookingReview::class, 'reviewed_user_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function customerConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'customer_id');
    }

    public function providerConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'provider_id');
    }

    public function equipmentReviewsReceived(): HasManyThrough
    {
        return $this->hasManyThrough(
            EquipmentReview::class,
            Equipment::class,
            'provider_id',
            'equipment_id',
        );
    }
}
