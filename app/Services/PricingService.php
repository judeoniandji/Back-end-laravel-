<?php

namespace App\Services;

use App\Models\DeliveryZone;

class PricingService
{
    private const BASE_FEE = 1000;
    private const FEE_PER_KM = 150;

    private const COMMISSION_RATES = [
        'parcel' => 15,
        'food' => 18,
        'shopping' => 18,
    ];

    /**
     * Calculer les frais de livraison
     */
    public function calculate(string $serviceType, float $distance, ?string $deliveryZoneId = null): array
    {
        $baseFee = self::BASE_FEE;
        $distanceFee = round($distance * self::FEE_PER_KM);
        $totalFee = $baseFee + $distanceFee;

        // Ajouter les frais de zone si applicable
        if ($deliveryZoneId) {
            $zone = DeliveryZone::find($deliveryZoneId);
            if ($zone) {
                $totalFee += $zone->extra_fee;
            }
        }

        $commissionRate = self::COMMISSION_RATES[$serviceType] ?? 15;
        $commissionAmount = round($totalFee * ($commissionRate / 100));
        $driverEarnings = $totalFee - $commissionAmount;

        return [
            'base_fee' => $baseFee,
            'distance_fee' => $distanceFee,
            'total_fee' => $totalFee,
            'commission_rate' => $commissionRate,
            'commission_amount' => $commissionAmount,
            'driver_earnings' => $driverEarnings,
        ];
    }
}
