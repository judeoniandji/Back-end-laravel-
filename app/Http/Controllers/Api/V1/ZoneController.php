<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    /**
     * Lister toutes les zones de livraison actives
     */
    public function index(Request $request)
    {
        $zones = DeliveryZone::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('extra_fee')
            ->get([
                'id',
                'name',
                'description',
                'extra_fee',
                'sort_order'
            ]);

        return response()->json([
            'success' => true,
            'data' => $zones
        ]);
    }

    /**
     * Afficher les détails d'une zone
     */
    public function show(DeliveryZone $zone)
    {
        if (!$zone->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Zone non disponible'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $zone
        ]);
    }

    /**
     * Vérifier si une adresse est dans une zone de livraison
     */
    public function check(Request $request)
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric'
        ]);

        // Trouver la zone correspondant aux coordonnées
        // À implémenter selon votre système de géolocalisation
        $zone = DeliveryZone::where('is_active', true)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'is_covered' => !is_null($zone),
                'zone' => $zone ? [
                    'id' => $zone->id,
                    'name' => $zone->name,
                    'extra_fee' => $zone->extra_fee
                ] : null,
                'message' => $zone ? 'Zone couverte' : 'Zone non couverte pour le moment'
            ]
        ]);
    }
}
