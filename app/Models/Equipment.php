<?php

namespace App\Models;

use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'operator_name',
        'name',
        'category',
        'description',
        'location',
        'daily_rate',
        'price_type',
        'purchase_date',
        'image',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'decimal:2',
            'purchase_date' => 'date',
            'is_available' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (Equipment $equipment): void {
            if (is_string($equipment->location) && trim($equipment->location) !== '') {
                $equipment->location = trim($equipment->location);
                Location::query()->firstOrCreate(['name' => $equipment->location]);
            }
        });
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeAvailableForBooking(Builder $query): Builder
    {
        return $query
            ->where('is_available', true)
            ->whereDoesntHave('bookings', fn (Builder $bookings): Builder => $bookings->where('status', 'confirmed'));
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(EquipmentReview::class);
    }

    public function isUnavailableOn(string $date): bool
    {
        if (! $this->is_available) {
            return true;
        }

        return $this->bookings()
            ->where('status', 'confirmed')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();
    }
}
