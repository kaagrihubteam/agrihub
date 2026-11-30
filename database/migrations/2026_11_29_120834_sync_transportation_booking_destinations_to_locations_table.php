<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('transportation_bookings')
            ->whereNotNull('destination')
            ->whereRaw('destination <> TRIM(destination)')
            ->update(['destination' => DB::raw('TRIM(destination)')]);

        DB::table('transportation_bookings')
            ->select(['id', 'destination'])
            ->whereNotNull('destination')
            ->whereRaw('TRIM(destination) <> ?', [''])
            ->orderBy('id')
            ->chunkById(100, static function (Collection $bookings): void {
                $createdAt = now();
                $locations = [];

                foreach ($bookings as $booking) {
                    $name = trim($booking->destination);
                    $locations[$name] = [
                        'name' => $name,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ];
                }

                if ($locations !== []) {
                    DB::table('locations')->insertOrIgnore(array_values($locations));
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Registered destinations may have since been reused by other records.
    }
};
