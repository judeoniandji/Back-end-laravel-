// database/migrations/2026_01_01_000007_create_driver_vehicles_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_vehicles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('driver_id');
            $table->foreignUuid('vehicle_type_id')->references('id')->on('vehicle_types')->onDelete('cascade');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('plate_number')->nullable();
            $table->string('color')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('driver_id')->references('id')->on('users')->onDelete('cascade');

            $table->index('driver_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_vehicles');
    }
};
