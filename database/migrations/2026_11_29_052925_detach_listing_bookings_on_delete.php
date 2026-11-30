<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['equipment_id']);
            $table->unsignedBigInteger('equipment_id')->nullable()->change();
            $table->foreign('equipment_id')->references('id')->on('equipment')->nullOnDelete();
        });

        Schema::table('transportation_bookings', function (Blueprint $table): void {
            $table->dropForeign(['transportation_service_id']);
            $table->unsignedBigInteger('transportation_service_id')->nullable()->change();
            $table->foreign('transportation_service_id')
                ->references('id')
                ->on('transportation_services')
                ->nullOnDelete();
        });

        Schema::table('equipment_reviews', function (Blueprint $table): void {
            $table->dropForeign(['equipment_id']);
            $table->unsignedBigInteger('equipment_id')->nullable()->change();
            $table->foreign('equipment_id')->references('id')->on('equipment')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (
            DB::table('bookings')->whereNull('equipment_id')->exists()
            || DB::table('transportation_bookings')->whereNull('transportation_service_id')->exists()
            || DB::table('equipment_reviews')->whereNull('equipment_id')->exists()
        ) {
            throw new RuntimeException('Cannot restore required listing references while detached booking history exists.');
        }

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['equipment_id']);
            $table->unsignedBigInteger('equipment_id')->nullable(false)->change();
            $table->foreign('equipment_id')->references('id')->on('equipment')->restrictOnDelete();
        });

        Schema::table('transportation_bookings', function (Blueprint $table): void {
            $table->dropForeign(['transportation_service_id']);
            $table->unsignedBigInteger('transportation_service_id')->nullable(false)->change();
            $table->foreign('transportation_service_id')
                ->references('id')
                ->on('transportation_services')
                ->restrictOnDelete();
        });

        Schema::table('equipment_reviews', function (Blueprint $table): void {
            $table->dropForeign(['equipment_id']);
            $table->unsignedBigInteger('equipment_id')->nullable(false)->change();
            $table->foreign('equipment_id')->references('id')->on('equipment')->cascadeOnDelete();
        });
    }
};
