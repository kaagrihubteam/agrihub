<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    protected $fillable = ['name'];

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'location', 'name');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'farm_location', 'name');
    }

    public function transportationBookings(): HasMany
    {
        return $this->hasMany(TransportationBooking::class, 'destination', 'name');
    }

    public function farmers(): HasMany
    {
        return $this->hasMany(User::class, 'address', 'name')->where('role', 'user');
    }

    public function providers(): HasMany
    {
        return $this->hasMany(User::class, 'address', 'name')->where('role', 'provider');
    }
}
