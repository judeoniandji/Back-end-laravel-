<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'client_id',
        'driver_id',
        'service_type',
        'category_id',
        'delivery_zone_id',
        'payment_method_id',
        'promotion_id',
        'pickup_location',
        'delivery_location',
        'status',
        'estimated_distance_km',
        'base_fee',
        'distance_fee',
        'total_fee',
        'commission_rate',
        'commission_amount',
        'driver_earnings',
        'discount_amount',
        'payment_method',
        'payment_status',
        'client_rating',
        'driver_rating',
        'cancelled_at',
        'delivered_at',
    ];

    protected $casts = [
        'pickup_location' => 'array',
        'delivery_location' => 'array',
        'estimated_distance_km' => 'float',
        'base_fee' => 'integer',
        'distance_fee' => 'integer',
        'total_fee' => 'integer',
        'commission_rate' => 'float',
        'commission_amount' => 'integer',
        'driver_earnings' => 'integer',
        'discount_amount' => 'integer',
        'client_rating' => 'integer',
        'driver_rating' => 'integer',
        'cancelled_at' => 'datetime',
        'delivered_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relations
    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function deliveryZone()
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function promotions()
    {
        return $this->belongsToMany(Promotion::class, 'order_promotion')
            ->withPivot('discount_applied')
            ->withTimestamps();
    }

    public function timeline()
    {
        return $this->hasMany(OrderTimeline::class);
    }

    // App\Models\Order.php

    /**
     * Toutes les notes associées à cette commande
     */
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * Note du client vers le livreur
     */
    public function clientToDriverRating()
    {
        return $this->hasOne(Rating::class)
            ->where('rater_type', 'client')
            ->where('rated_type', 'driver');
    }

    /**
     * Note du livreur vers le client
     */
    public function driverToClientRating()
    {
        return $this->hasOne(Rating::class)
            ->where('rater_type', 'driver')
            ->where('rated_type', 'client');
    }
}
