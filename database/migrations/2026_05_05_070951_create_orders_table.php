// database/migrations/2026_01_01_000002_create_orders_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('client_id');
            $table->uuid('driver_id')->nullable();
            $table->enum('service_type', ['parcel', 'food', 'shopping']);
            $table->uuid('category_id')->nullable();
            $table->uuid('delivery_zone_id')->nullable();
            $table->uuid('payment_method_id')->nullable();
            $table->uuid('promotion_id')->nullable();

            // Locations (JSON)
            $table->json('pickup_location');
            $table->json('delivery_location');

            // Status
            $table->enum('status', [
                'pending', 'accepted', 'picked_up', 'in_transit', 'delivered', 'cancelled'
            ])->default('pending');

            // Pricing
            $table->float('estimated_distance_km')->default(0);
            $table->integer('base_fee')->default(1000);
            $table->integer('distance_fee')->default(0);
            $table->integer('total_fee')->default(0);
            $table->float('commission_rate')->default(15);
            $table->integer('commission_amount')->default(0);
            $table->integer('driver_earnings')->default(0);
            $table->integer('discount_amount')->default(0);

            // Payment
            $table->enum('payment_method', ['cash', 'airtel_money', 'moov_money']);
            $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending');

            // Ratings
            $table->integer('client_rating')->nullable(); // 1-5
            $table->integer('driver_rating')->nullable(); // 1-5

            // Timestamps
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
  
            // Foreign keys (will be added after migration with explicit names)
            $table->foreign('client_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('driver_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('set null');
            $table->foreign('delivery_zone_id')->references('id')->on('delivery_zones')->onDelete('set null');
            $table->foreign('payment_method_id')->references('id')->on('payment_methods')->onDelete('set null');
            $table->foreign('promotion_id')->references('id')->on('promotions')->onDelete('set null');

            $table->index(['client_id', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
