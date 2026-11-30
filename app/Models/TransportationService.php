<?php

namespace App\Models;

use Database\Factories\TransportationServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportationService extends Model
{
    /** @use HasFactory<TransportationServiceFactory> */
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'name',
        'vehicle_type',
        'capacity',
        'operator_name',
        'description',
        'service_area',
        'rate_per_day',
        'price_type',
        'image',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'rate_per_day' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(TransportationBooking::class);
    }

    public function scopeAvailableForBooking(Builder $query): Builder
    {
        return $query
            ->where('is_available', true)
            ->whereDoesntHave('bookings', fn (Builder $bookings): Builder => $bookings->where('status', 'confirmed'));
    }
}
