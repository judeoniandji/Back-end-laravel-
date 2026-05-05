<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Traits\ResponseFormat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    use ResponseFormat;

    /**
     * Historique des commandes du client
     */
    public function orderHistory(Request $request)
    {
        $user = $request->user();

        $orders = Order::where('client_id', $user->id)
            ->with(['driver', 'category', 'deliveryZone'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $meta = [
            'current_page' => $orders->currentPage(),
            'last_page' => $orders->lastPage(),
            'per_page' => $orders->perPage(),
            'total' => $orders->total(),
            'summary' => [
                'total_orders' => $orders->total(),
                'total_spent' => Order::where('client_id', $user->id)
                    ->where('status', 'delivered')
                    ->sum('total_fee'),
                'average_rating' => round($user->ratingsReceived()
                    ->where('rated_type', 'client')
                    ->avg('rating') ?? 0, 1)
            ]
        ];

        return $this->ResponseOk('Historique des commandes', $orders->items(), $meta);
    }

    /**
     * Statistiques du client
     */
    public function statistics(Request $request)
    {
        $user = $request->user();

        $preferredService = Order::where('client_id', $user->id)
            ->select('service_type', DB::raw('count(*) as total'))
            ->groupBy('service_type')
            ->orderBy('total', 'desc')
            ->first();

        $stats = [
            'total_orders' => Order::where('client_id', $user->id)->count(),
            'completed_orders' => Order::where('client_id', $user->id)
                ->where('status', 'delivered')
                ->count(),
            'cancelled_orders' => Order::where('client_id', $user->id)
                ->where('status', 'cancelled')
                ->count(),
            'total_spent' => Order::where('client_id', $user->id)
                ->where('status', 'delivered')
                ->sum('total_fee'),
            'average_order_value' => round(Order::where('client_id', $user->id)
                ->where('status', 'delivered')
                ->avg('total_fee') ?? 0, 0),
            'preferred_service' => $preferredService ? [
                'type' => $preferredService->service_type,
                'count' => $preferredService->total
            ] : null,
            'current_month' => [
                'orders' => Order::where('client_id', $user->id)
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
                'spent' => Order::where('client_id', $user->id)
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->where('status', 'delivered')
                    ->sum('total_fee')
            ]
        ];

        return $this->ResponseOk('Statistiques client', $stats);
    }

    /**
     * Adresses favorites du client
     */
    public function favorites(Request $request)
    {
        $user = $request->user();

        // Récupérer les adresses des commandes récentes comme suggestions
        $recentAddresses = Order::where('client_id', $user->id)
            ->whereIn('status', ['delivered', 'completed'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['delivery_location', 'pickup_location']);

        $addresses = [];
        foreach ($recentAddresses as $order) {
            if ($order->delivery_location) {
                $addresses[] = [
                    'type' => 'delivery',
                    'address' => $order->delivery_location['address'] ?? '',
                    'latitude' => $order->delivery_location['latitude'] ?? null,
                    'longitude' => $order->delivery_location['longitude'] ?? null,
                ];
            }
        }

        // Éviter les doublons
        $addresses = array_unique($addresses, SORT_REGULAR);

        return $this->ResponseOk('Adresses favorites', array_slice($addresses, 0, 5));
    }

    /**
     * Ajouter une adresse favorite
     */
    public function addFavorite(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'address' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric'
        ]);

        // À implémenter avec une table client_favorites
        // Pour le MVP, on simule
        return $this->ResponseCreated('Adresse favorite ajoutée', $validated);
    }

    /**
     * Supprimer une adresse favorite
     */
    public function removeFavorite($id, Request $request)
    {
        // À implémenter
        return $this->ResponseOk('Adresse favorite supprimée');
    }

    /**
     * Moyens de paiement sauvegardés
     */
    public function paymentMethods(Request $request)
    {
        $defaultMethods = [
            ['id' => 'cash', 'name' => 'Espèces', 'type' => 'cash', 'icon' => '💰', 'is_default' => true],
            ['id' => 'airtel', 'name' => 'Airtel Money', 'type' => 'mobile_money', 'icon' => '📱'],
            ['id' => 'moov', 'name' => 'Moov Money', 'type' => 'mobile_money', 'icon' => '📱']
        ];

        return $this->ResponseOk('Moyens de paiement', $defaultMethods);
    }

    /**
     * Sauvegarder un moyen de paiement
     */
    public function savePaymentMethod(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:airtel_money,moov_money',
            'phone' => 'required|string|regex:/^[0-9]{9,12}$/'
        ]);

        // À implémenter avec une table saved_payment_methods
        return $this->ResponseCreated('Moyen de paiement sauvegardé', $validated);
    }

    /**
     * Supprimer un moyen de paiement sauvegardé
     */
    public function deletePaymentMethod($id, Request $request)
    {
        return $this->ResponseOk('Moyen de paiement supprimé');
    }
}
