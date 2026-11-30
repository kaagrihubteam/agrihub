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
        Schema::create('transportation_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('vehicle_type', 80);
            $table->string('capacity', 120);
            $table->text('description');
            $table->string('service_area', 255);
            $table->decimal('rate_per_trip', 10, 2);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['is_available', 'service_area']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transportation_services');
    }
};
