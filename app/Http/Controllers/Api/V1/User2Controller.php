<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderTimeline;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    protected $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    /**
     * Liste des commandes selon le rôle
     * - Client : ses commandes créées
     * - Driver : ses livraisons effectuées
     * - Double rôle : les deux (avec distinction)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Order::with(['client', 'driver', 'category', 'deliveryZone'])
                     ->orderBy('created_at', 'desc');

        // Filtrer selon les rôles
        if ($user->hasRole('client') && !$user->hasRole('driver')) {
            // Client pur
            $query->where('client_id', $user->id);
        }
        elseif ($user->hasRole('driver') && !$user->hasRole('client')) {
            // Driver pur
            $query->where('driver_id', $user->id);
        }
        else {
            // Double rôle : union des deux
            $query->where(function($q) use ($user) {
                $q->where('client_id', $user->id)
                  ->orWhere('driver_id', $user->id);
            });
        }

        $orders = $query->paginate(15);

        // Enrichir avec contexte
        $orders->getCollection()->transform(function($order) use ($user) {
            $order->role_context = $order->client_id === $user->id ? 'client' : 'driver';
            $order->my_amount = $order->client_id === $user->id
                ? $order->total_fee
                : $order->driver_earnings;
            return $order;
        });

        return response()->json([
            'success' => true,
            'data' => $orders,
            'meta' => [
                'user_roles' => $user->getRoleNames(),
                'viewing_as' => $user->hasRole(['client', 'driver']) ? 'both' : ($user->hasRole('client') ? 'client' : 'driver')
            ]
        ]);
    }

    /**
     * Créer une commande (Client only)
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if (!$user->hasRole('client')) {
            return response()->json([
                'success' => false,
                'message' => 'Seuls les clients peuvent créer des commandes'
            ], 403);
        }

        $validated = $request->validate([
            'service_type' => 'required|in:parcel,food,shopping',
            'pickup_location' => 'required|array',
            'pickup_location.address' => 'required|string',
            'pickup_location.latitude' => 'required|numeric',
            'pickup_location.longitude' => 'required|numeric',
            'delivery_location' => 'required|array',
            'delivery_location.address' => 'required|string',
            'delivery_location.latitude' => 'required|numeric',
            'delivery_location.longitude' => 'required|numeric',
            'payment_method' => 'required|in:cash,airtel_money,moov_money',
            'category_id' => 'nullable|exists:categories,id',
            'delivery_zone_id' => 'nullable|exists:delivery_zones,id',
            'notes' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            // Calculer la distance
            $distance = $this->calculateDistance(
                $validated['pickup_location']['latitude'],
                $validated['pickup_location']['longitude'],
                $validated['delivery_location']['latitude'],
                $validated['delivery_location']['longitude']
            );

            // Calculer les frais
            $pricing = $this->pricingService->calculate(
                $validated['service_type'],
                $distance,
                $validated['delivery_zone_id']
            );

            // Créer la commande
            $order = Order::create([
                'client_id' => $user->id,
                'service_type' => $validated['service_type'],
                'pickup_location' => $validated['pickup_location'],
                'delivery_location' => $validated['delivery_location'],
                'estimated_distance_km' => $distance,
                'base_fee' => $pricing['base_fee'],
                'distance_fee' => $pricing['distance_fee'],
                'total_fee' => $pricing['total_fee'],
                'commission_rate' => $pricing['commission_rate'],
                'commission_amount' => $pricing['commission_amount'],
                'driver_earnings' => $pricing['driver_earnings'],
                'payment_method' => $validated['payment_method'],
                'payment_status' => $validated['payment_method'] === 'cash' ? 'pending' : 'pending',
                'category_id' => $validated['category_id'] ?? null,
                'delivery_zone_id' => $validated['delivery_zone_id'] ?? null,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Timeline
            OrderTimeline::create([
                'order_id' => $order->id,
                'status' => 'pending',
                'changed_by' => $user->id,
                'notes' => 'Commande créée'
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Commande créée avec succès',
                'data' => $order->load(['client', 'category', 'deliveryZone'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Accepter une commande (Driver only)
     */
    public function accept(Order $order, Request $request)
    {
        $user = $request->user();

        if (!$user->hasRole('driver')) {
            return response()->json([
                'success' => false,
                'message' => 'Seuls les livreurs peuvent accepter des commandes'
            ], 403);
        }

        if ($order->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Cette commande n\'est plus disponible'
            ], 400);
        }

        if ($order->client_id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas accepter votre propre commande'
            ], 400);
        }

        try {
            DB::beginTransaction();

            $order->update([
                'driver_id' => $user->id,
                'status' => 'accepted'
            ]);

            OrderTimeline::create([
                'order_id' => $order->id,
                'status' => 'accepted',
                'changed_by' => $user->id,
                'notes' => 'Commande acceptée par le livreur'
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Commande acceptée',
                'data' => $order
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Marquer comme récupéré (Driver only)
     */
    public function pickup(Order $order, Request $request)
    {
        $user = $request->user();

        if ($order->driver_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'êtes pas assigné à cette commande'
            ], 403);
        }

        if ($order->status !== 'accepted') {
            return response()->json([
                'success' => false,
                'message' => 'La commande doit être acceptée avant d\'être récupérée'
            ], 400);
        }

        $order->update(['status' => 'picked_up']);

        OrderTimeline::create([
            'order_id' => $order->id,
            'status' => 'picked_up',
            'changed_by' => $user->id,
            'location' => $request->input('location'),
            'notes' => 'Colis récupéré'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Colis récupéré',
            'data' => $order
        ]);
    }

    /**
     * Marquer comme en transit (Driver only)
     */
    public function inTransit(Order $order, Request $request)
    {
        $user = $request->user();

        if ($order->driver_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'êtes pas assigné à cette commande'
            ], 403);
        }

        if ($order->status !== 'picked_up') {
            return response()->json([
                'success' => false,
                'message' => 'La commande doit être récupérée avant d\'être en transit'
            ], 400);
        }

        $order->update(['status' => 'in_transit']);

        OrderTimeline::create([
            'order_id' => $order->id,
            'status' => 'in_transit',
            'changed_by' => $user->id,
            'location' => $request->input('location'),
            'notes' => 'En cours de livraison'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Commande en transit',
            'data' => $order
        ]);
    }

    /**
     * Marquer comme livré (Driver only)
     */
    public function deliver(Order $order, Request $request)
    {
        $user = $request->user();

        if ($order->driver_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'êtes pas assigné à cette commande'
            ], 403);
        }

        if ($order->status !== 'in_transit') {
            return response()->json([
                'success' => false,
                'message' => 'La commande doit être en transit avant d\'être livrée'
            ], 400);
        }

        try {
            DB::beginTransaction();

            $order->update([
                'status' => 'delivered',
                'delivered_at' => now()
            ]);

            OrderTimeline::create([
                'order_id' => $order->id,
                'status' => 'delivered',
                'changed_by' => $user->id,
                'location' => $request->input('location'),
                'notes' => 'Livraison effectuée'
            ]);

            // Mettre à jour les statistiques du livreur
            $user->increment('total_orders');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Commande livrée avec succès',
                'data' => $order
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Annuler une commande (Client: pending only | Driver: accepted/picked_up)
     */
    public function cancel(Order $order, Request $request)
    {
        $user = $request->user();

        $isClient = $order->client_id === $user->id;
        $isDriver = ($order->driver_id === $user->id);

        if (!$isClient && !$isDriver && !$user->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'êtes pas autorisé à annuler cette commande'
            ], 403);
        }

        // Règles métier
        if ($isClient && $order->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Un client ne peut annuler qu\'une commande en attente'
            ], 400);
        }

        if ($isDriver && !in_array($order->status, ['accepted', 'picked_up'])) {
            return response()->json([
                'success' => false,
                'message' => 'Un livreur ne peut annuler qu\'une commande acceptée ou récupérée'
            ], 400);
        }

        $order->update([
            'status' => 'cancelled',
            'cancelled_at' => now()
        ]);

        OrderTimeline::create([
            'order_id' => $order->id,
            'status' => 'cancelled',
            'changed_by' => $user->id,
            'notes' => $request->input('reason', 'Annulée par ' . ($isClient ? 'client' : 'livreur'))
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Commande annulée',
            'data' => $order
        ]);
    }

    /**
     * Mettre à jour la position GPS (Driver only)
     */
    public function updateLocation(Order $order, Request $request)
    {
        $user = $request->user();

        if ($order->driver_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'êtes pas assigné à cette commande'
            ], 403);
        }

        $validated = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric'
        ]);

        // Mettre à jour la dernière timeline avec position
        $lastTimeline = $order->timeline()->latest()->first();
        if ($lastTimeline) {
            $location = $lastTimeline->location ?? [];
            $location['last_known'] = $validated;
            $lastTimeline->update(['location' => $location]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Position mise à jour'
        ]);
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta/2) * sin($latDelta/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta/2) * sin($lonDelta/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return round($earthRadius * $c, 2);
    }
}
