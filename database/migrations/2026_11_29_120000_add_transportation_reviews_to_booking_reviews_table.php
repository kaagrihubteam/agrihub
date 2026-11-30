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
        Schema::table('booking_reviews', function (Blueprint $table) {
            $table->foreignId('transportation_booking_id')
                ->nullable()
                ->after('booking_id')
                ->constrained('transportation_bookings')
                ->cascadeOnDelete();
            $table->unique(
                ['transportation_booking_id', 'reviewer_id'],
                'booking_reviews_transportation_reviewer_unique',
            );
            $table->foreignId('booking_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('booking_reviews')
            ->whereNotNull('transportation_booking_id')
            ->delete();

        Schema::table('booking_reviews', function (Blueprint $table) {
            $table->dropUnique('booking_reviews_transportation_reviewer_unique');
            $table->dropForeign(['transportation_booking_id']);
            $table->dropColumn('transportation_booking_id');
            $table->foreignId('booking_id')->nullable(false)->change();
        });
    }
};
