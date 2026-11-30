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
            $table->renameColumn('rate_per_trip', 'rate_per_day');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transportation_services', function (Blueprint $table) {
            $table->renameColumn('rate_per_day', 'rate_per_trip');
        });
    }
};
