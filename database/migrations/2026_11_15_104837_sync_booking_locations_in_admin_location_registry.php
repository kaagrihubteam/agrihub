<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->string('name', 255)->change();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['farm_location', 'status'], 'bookings_farm_location_status_index');
        });

        DB::table('bookings')
            ->whereNotNull('farm_location')
            ->whereRaw('farm_location <> TRIM(farm_location)')
            ->update(['farm_location' => DB::raw('TRIM(farm_location)')]);

        DB::table('bookings')
            ->select(['id', 'farm_location'])
            ->whereNotNull('farm_location')
            ->whereRaw('TRIM(farm_location) <> ?', [''])
            ->orderBy('id')
            ->chunkById(100, static function ($bookings): void {
                $createdAt = now();
                $locations = [];

                foreach ($bookings as $booking) {
                    $name = trim($booking->farm_location);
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
        $hasLongLocationName = DB::table('locations')->pluck('name')
            ->contains(static fn (string $name): bool => mb_strlen($name) > 160);

        if ($hasLongLocationName) {
            throw new RuntimeException('Location names longer than 160 characters must be shortened before rolling back.');
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_farm_location_status_index');
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->string('name', 160)->change();
        });
    }
};
