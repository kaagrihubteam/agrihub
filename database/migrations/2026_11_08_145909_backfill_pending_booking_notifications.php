<?php

use App\Models\User;
use App\Notifications\BookingRequestReceived;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $pendingBookings = DB::table('bookings')
            ->join('equipment', 'bookings.equipment_id', '=', 'equipment.id')
            ->join('users as providers', 'equipment.provider_id', '=', 'providers.id')
            ->join('users as customers', 'bookings.user_id', '=', 'customers.id')
            ->where('bookings.status', 'pending')
            ->where('providers.notifications_enabled', true)
            ->select([
                'bookings.id as booking_id',
                'bookings.start_date',
                'bookings.end_date',
                'equipment.provider_id',
                'equipment.name as equipment_name',
                'customers.name as customer_name',
            ])
            ->orderBy('bookings.id')
            ->cursor();

        foreach ($pendingBookings as $booking) {
            $timestamp = now();

            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => BookingRequestReceived::class,
                'notifiable_type' => User::class,
                'notifiable_id' => $booking->provider_id,
                'data' => json_encode([
                    'booking_id' => $booking->booking_id,
                    'customer_name' => $booking->customer_name,
                    'equipment_name' => $booking->equipment_name,
                    'start_date' => $booking->start_date,
                    'end_date' => $booking->end_date,
                    'legacy_backfill' => true,
                ], JSON_THROW_ON_ERROR),
                'read_at' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('notifications')
            ->where('type', BookingRequestReceived::class)
            ->where('data', 'like', '%"legacy_backfill":true%')
            ->delete();
    }
};
