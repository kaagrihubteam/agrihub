<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transportation_services', function (Blueprint $table) {
            $table->string('operator_name')->nullable();
        });

        Schema::table('transportation_bookings', function (Blueprint $table) {
            $table->text('cargo_description')->nullable();
            $table->string('estimated_load')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transportation_bookings', function (Blueprint $table) {
            $table->dropColumn(['cargo_description', 'estimated_load']);
        });

        Schema::table('transportation_services', function (Blueprint $table) {
            $table->dropColumn('operator_name');
        });
    }
};
