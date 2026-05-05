<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DriverDocument;
use App\Models\DriverVehicle;
use App\Models\Order;
use App\Traits\ResponseFormat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverController extends Controller
{
    use ResponseFormat;

    /**
     * Commandes disponibles à accepter
     */
    public function availableOrders(Request $request)
    {
        $user = $request->user();

        $orders = Order::where('status', 'pending')
            ->whereNull('driver_id')
            ->with(['client', 'category', 'deliveryZone'])
            ->orderBy('created_at', 'asc')
            ->paginate(10);

        if ($request->has('latitude') && $request->has('longitude')) {
            $orders->getCollection()->transform(function($order) use ($request) {
                $distance = $this->calculateDistance(
                    $request->latitude,
                    $request->longitude,
                    $order->pickup_location['latitude'],
                    $order->pickup_location['longitude']
                );
                $order->distance_from_me = round($distance, 2);
                return $order;
            });
        }

        $meta = [
            'current_page' => $orders->currentPage(),
            'last_page' => $orders->lastPage(),
            'per_page' => $orders->perPage(),
            'total' => $orders->total(),
            'available_count' => $orders->total()
        ];

        return $this->ResponseOk('Commandes disponibles récupérées', $orders->items(), $meta);
    }

    /**
     * Documents du livreur
     */
    public function documents(Request $request)
    {
        $user = $request->user();

        $documents = DriverDocument::where('driver_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $required = [
            ['type' => 'id_card', 'name' => 'Carte d\'identité', 'required' => true],
            ['type' => 'driving_license', 'name' => 'Permis de conduire', 'required' => true],
            ['type' => 'vehicle_registration', 'name' => 'Carte grise', 'required' => true],
            ['type' => 'profile_photo', 'name' => 'Photo de profil', 'required' => true],
        ];

        return $this->ResponseOk('Documents récupérés', [
            'documents' => $documents,
            'required_documents' => $required,
            'is_complete' => $documents->whereIn('status', ['approved'])->count() >= 4
        ]);
    }

    /**
     * Upload d'un document
     */
    public function uploadDocument(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'document_type' => 'required|in:id_card,driving_license,vehicle_registration,profile_photo',
            'document_url' => 'required|url|max:500',
        ]);

        // Vérifier si un document du même type existe déjà
        $existing = DriverDocument::where('driver_id', $user->id)
            ->where('document_type', $validated['document_type'])
            ->where('status', 'approved')
            ->first();

        if ($existing) {
            return $this->ResponseERROR('Vous avez déjà un document approuvé de ce type');
        }

        $document = DriverDocument::create([
            'driver_id' => $user->id,
            'document_type' => $validated['document_type'],
            'document_url' => $validated['document_url'],
            'status' => 'pending'
        ]);

        return $this->ResponseCreated('Document soumis avec succès, en attente de validation', $document);
    }

    /**
     * Supprimer un document
     */
    public function deleteDocument(DriverDocument $document, Request $request)
    {
        if ($document->driver_id !== $request->user()->id) {
            return $this->ResponseForbidden('Vous n\'êtes pas autorisé à supprimer ce document');
        }

        if ($document->status === 'approved') {
            return $this->ResponseERROR('Un document approuvé ne peut pas être supprimé');
        }

        $document->delete();

        return $this->ResponseOk('Document supprimé avec succès');
    }

    /**
     * Informations du véhicule
     */
    public function getVehicle(Request $request)
    {
        $vehicle = DriverVehicle::where('driver_id', $request->user()->id)->first();

        return $this->ResponseOk('Informations véhicule récupérées', $vehicle);
    }

    /**
     * Créer ou mettre à jour le véhicule
     */
    public function createVehicle(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'vehicle_type' => 'required|in:moto,voiture,velo',
            'brand' => 'nullable|string|max:50',
            'model' => 'nullable|string|max:50',
            'plate_number' => 'nullable|string|max:20',
            'color' => 'nullable|string|max:30',
        ]);

        $vehicle = DriverVehicle::updateOrCreate(
            ['driver_id' => $user->id],
            $validated
        );

        return $this->ResponseOk('Véhicule enregistré avec succès', $vehicle);
    }

    /**
     * Mettre à jour le véhicule
     */
    public function updateVehicle(Request $request)
    {
        return $this->createVehicle($request);
    }

    /**
     * Statistiques du livreur
     */
    public function statistics(Request $request)
    {
        $user = $request->user();

        $stats = [
            'total_deliveries' => Order::where('driver_id', $user->id)
                ->where('status', 'delivered')
                ->count(),
            'total_earnings' => Order::where('driver_id', $user->id)
                ->where('status', 'delivered')
                ->sum('driver_earnings'),
            'average_rating' => round($user->ratingsReceived()
                ->where('rated_type', 'driver')
                ->avg('rating') ?? 0, 1),
            'current_month' => [
                'deliveries' => Order::where('driver_id', $user->id)
                    ->where('status', 'delivered')
                    ->whereMonth('delivered_at', now()->month)
                    ->count(),
                'earnings' => Order::where('driver_id', $user->id)
                    ->where('status', 'delivered')
                    ->whereMonth('delivered_at', now()->month)
                    ->sum('driver_earnings'),
            ],
            'today' => [
                'deliveries' => Order::where('driver_id', $user->id)
                    ->where('status', 'delivered')
                    ->whereDate('delivered_at', now()->toDateString())
                    ->count(),
                'earnings' => Order::where('driver_id', $user->id)
                    ->where('status', 'delivered')
                    ->whereDate('delivered_at', now()->toDateString())
                    ->sum('driver_earnings'),
            ]
        ];

        return $this->ResponseOk('Statistiques récupérées', $stats);
    }

    /**
     * Historique des gains
     */
    public function earnings(Request $request)
    {
        $user = $request->user();

        $earnings = Order::where('driver_id', $user->id)
            ->where('status', 'delivered')
            ->select('id', 'total_fee', 'driver_earnings', 'commission_amount', 'delivered_at', 'service_type')
            ->orderBy('delivered_at', 'desc')
            ->paginate(15);

        $meta = [
            'current_page' => $earnings->currentPage(),
            'last_page' => $earnings->lastPage(),
            'per_page' => $earnings->perPage(),
            'total' => $earnings->total(),
            'summary' => [
                'total' => $earnings->sum('driver_earnings'),
                'average_per_delivery' => round($earnings->avg('driver_earnings') ?? 0, 0)
            ]
        ];

        return $this->ResponseOk('Historique des gains', $earnings->items(), $meta);
    }

    /**
     * Historique des gains par période
     */
    public function earningsHistory(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'period' => 'sometimes|in:week,month,year',
        ]);

        $period = $validated['period'] ?? 'month';

        $query = Order::where('driver_id', $user->id)
            ->where('status', 'delivered');

        if ($period === 'week') {
            $query->whereBetween('delivered_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($period === 'month') {
            $query->whereMonth('delivered_at', now()->month)
                  ->whereYear('delivered_at', now()->year);
        } elseif ($period === 'year') {
            $query->whereYear('delivered_at', now()->year);
        }

        $earnings = $query->sum('driver_earnings');
        $count = $query->count();

        return $this->ResponseOk('Historique des gains', [
            'period' => $period,
            'total_earnings' => $earnings,
            'total_deliveries' => $count,
            'average_per_delivery' => $count > 0 ? round($earnings / $count, 0) : 0
        ]);
    }

    /**
     * Définir la disponibilité
     */
    public function setAvailability(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'is_available' => 'required|boolean'
        ]);

        $user->is_available_for_delivery = $validated['is_available'];
        $user->save();

        $message = $validated['is_available'] ? 'Vous êtes maintenant disponible' : 'Vous n\'êtes plus disponible';

        return $this->ResponseOk($message, ['is_available' => $validated['is_available']]);
    }

    /**
     * Obtenir la disponibilité
     */
    public function getAvailability(Request $request)
    {
        $user = $request->user();

        return $this->ResponseOk('Statut de disponibilité', [
            'is_available' => $user->is_available_for_delivery ?? false
        ]);
    }

    /**
     * Avis reçus par le livreur
     */
    public function ratings(Request $request)
    {
        $user = $request->user();

        $ratings = $user->ratingsReceived()
            ->where('rated_type', 'driver')
            ->with(['rater'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $meta = [
            'current_page' => $ratings->currentPage(),
            'last_page' => $ratings->lastPage(),
            'per_page' => $ratings->perPage(),
            'total' => $ratings->total(),
            'average' => round($ratings->avg('rating') ?? 0, 1)
        ];

        return $this->ResponseOk('Avis reçus', $ratings->items(), $meta);
    }

    /**
     * Performances du livreur
     */
    public function performance(Request $request)
    {
        $user = $request->user();

        $avgDeliveryTime = DB::table('order_timeline as a')
            ->join('order_timeline as d', function($join) {
                $join->on('a.order_id', '=', 'd.order_id')
                     ->where('a.status', '=', 'accepted')
                     ->where('d.status', '=', 'delivered');
            })
            ->where('a.changed_by', $user->id)
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, a.created_at, d.created_at)) as avg_minutes')
            ->value('avg_minutes');

        return $this->ResponseOk('Performances', [
            'average_delivery_time_minutes' => round($avgDeliveryTime ?? 0),
            'completion_rate' => $this->calculateCompletionRate($user),
            'acceptance_rate' => 95
        ]);
    }

    private function calculateCompletionRate($user): int
    {
        $total = Order::where('driver_id', $user->id)->count();
        $completed = Order::where('driver_id', $user->id)
            ->where('status', 'delivered')
            ->count();

        return $total > 0 ? round(($completed / $total) * 100) : 100;
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta/2) * sin($latDelta/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta/2) * sin($lonDelta/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return round($earthRadius * $c, 2);
    }
}
