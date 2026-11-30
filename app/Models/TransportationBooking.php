<?php

namespace App\Models;

use Database\Factories\TransportationBookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportationBooking extends Model
{
    /** @use HasFactory<TransportationBookingFactory> */
    use HasFactory;

    protected $fillable = [
        'transportation_service_id',
        'user_id',
        'service_date',
        'pickup_location',
        'destination',
        'cargo_description',
        'estimated_load',
        'customer_note',
        'provider_note',
        'quantity',
        'quantity_unit',
        'total_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'quantity' => 'integer',
            'total_price' => 'decimal:2',
        ];
    }

    public function transportationService(): BelongsTo
    {
        return $this->belongsTo(TransportationService::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(BookingReview::class, 'transportation_booking_id');
    }
}
