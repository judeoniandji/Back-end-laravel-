<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\DeliveryZoneResource;
use App\Http\Resources\DriverVehicleResource;
use App\Http\Resources\PromotionResource;
use App\Http\Resources\SlideResource;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\DriverVehicleType;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\Slide;
use App\Models\User;
use App\Models\VehicleType;
use App\Traits\ResponseFormat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    use ResponseFormat;

    public function index()
    {
        // === SLIDES (bannières promotionnelles) ===
        $slides = Cache::remember(
            'home_slides',
            3600,
            fn() => SlideResource::collection(
                Slide::where('is_active', true)
                    ->where('platform', 'api')
                    ->orderBy('sort_order')
                    ->get()
            )
        );

        // === CATÉGORIES DE SERVICES ===
        $categories = Cache::remember(
            'home_categories',
            3600,
            fn() => CategoryResource::collection(
                Category::where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(['id', 'name', 'slug', 'icon', 'description', 'sort_order'])
            )
        );

        // === TYPES DE VÉHICULES DISPONIBLES ===
        $vehicleTypes = Cache::remember(
            'home_vehicle_types',
            3600,
            fn() => VehicleType::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'code', 'icon', 'description', 'base_rate', 'rate_per_km'])
        );

        // === ZONES DE LIVRAISON ===
        $deliveryZones = Cache::remember(
            'home_delivery_zones',
            3600,
            fn() => DeliveryZoneResource::collection(
                DeliveryZone::where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(['id', 'name', 'extra_fee', 'estimated_time'])
            )
        );

        // === PROMOTIONS ACTIVES ===
        $promotions = Cache::remember(
            'home_promotions',
            1800, // 30 minutes
            fn() => PromotionResource::collection(
                Promotion::where('is_active', true)
                    ->where('valid_from', '<=', now())
                    ->where('valid_until', '>=', now())
                    ->orderBy('discount_value', 'desc')
                    ->limit(5)
                    ->get(['id', 'code', 'name', 'discount_type', 'discount_value', 'min_order_amount'])
            )
        );

        // === STATISTIQUES GLOBALES ===
        $stats = Cache::remember('home_stats', 1800, function () {
            // Nombre de livreurs actifs
            $activeDrivers = User::role('driver')
                ->where('is_active', true)
                ->where('is_verified', true)
                ->count();

            // Nombre de clients actifs (qui ont commandé dans les 30 derniers jours)
            $activeClients = User::role('client')
                ->whereHas('ordersAsClient', function ($query) {
                    $query->where('created_at', '>=', now()->subDays(30));
                })
                ->count();

            // Nombre total de livraisons ce mois-ci
            $deliveriesThisMonth = Order::where('status', 'delivered')
                ->whereMonth('delivered_at', now()->month)
                ->whereYear('delivered_at', now()->year)
                ->count();

            // Temps de livraison moyen (en minutes)
            $avgDeliveryTime = Order::where('status', 'delivered')
                ->whereNotNull('delivered_at')
                ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, delivered_at)) as avg_time')
                ->value('avg_time');

            // Taux de satisfaction (notes >= 4)
            $satisfactionRate = Order::where('status', 'delivered')
                ->whereNotNull('client_rating')
                ->selectRaw('ROUND(AVG(CASE WHEN client_rating >= 4 THEN 1 ELSE 0 END) * 100, 1) as rate')
                ->value('rate') ?? 0;

            return [
                'active_drivers' => $activeDrivers,
                'active_clients' => $activeClients,
                'deliveries_this_month' => $deliveriesThisMonth,
                'avg_delivery_time_minutes' => round($avgDeliveryTime ?? 25),
                'satisfaction_rate' => $satisfactionRate,
            ];
        });

        // === APPELS À L'ACTION (CTA) ===
        $cta = [
            'become_driver' => [
                'title' => 'Devenez livreur',
                'subtitle' => 'Gagnez de l\'argent avec votre véhicule',
                'button_text' => 'Je postule',
                'button_link' => '/become-driver',
                'image' => '/images/cta/driver.jpg',
            ],
            'order_now' => [
                'title' => 'Besoin d\'une livraison ?',
                'subtitle' => 'Commandez en quelques clics',
                'button_text' => 'Commander maintenant',
                'button_link' => '/order',
                'image' => '/images/cta/order.jpg',
            ],
        ];

        return $this->ResponseOk('Accueil LivraGo', [
            'slides' => $slides,
            'categories' => $categories,
            'vehicle_types' => $vehicleTypes,
            'delivery_zones' => $deliveryZones,
            'promotions' => $promotions,
            'stats' => $stats,
            'cta' => $cta,
        ]);
    }

    /**
     * Récupérer les métriques pour le dashboard utilisateur
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return $this->ResponseUnauthorize();
        }

        if ($user->hasRole('driver')) {
            return $this->driverDashboard($user);
        }

        if ($user->hasRole('client')) {
            return $this->clientDashboard($user);
        }

        return $this->ResponseOk('Dashboard', [
            'message' => 'Bienvenue sur LivraGo',
            'user_roles' => $user->getRoleNames(),
        ]);
    }

    /**
     * Dashboard pour le livreur
     */
    private function driverDashboard($user)
    {
        // Commandes en cours
        $activeOrders = Order::where('driver_id', $user->id)
            ->whereIn('status', ['accepted', 'picked_up', 'in_transit'])
            ->with(['client', 'pickup_location', 'delivery_location'])
            ->get();

        // Gains aujourd'hui
        $todayEarnings = Order::where('driver_id', $user->id)
            ->where('status', 'delivered')
            ->whereDate('delivered_at', today())
            ->sum('driver_earnings');

        // Gains cette semaine
        $weekEarnings = Order::where('driver_id', $user->id)
            ->where('status', 'delivered')
            ->whereBetween('delivered_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->sum('driver_earnings');

        // Livraisons aujourd'hui
        $todayDeliveries = Order::where('driver_id', $user->id)
            ->where('status', 'delivered')
            ->whereDate('delivered_at', today())
            ->count();

        // Note moyenne
        $averageRating = $user->ratingsReceived()
            ->where('rated_type', 'driver')
            ->avg('rating') ?? 0;

        // Commandes disponibles à proximité
        $availableOrdersCount = Order::where('status', 'pending')
            ->whereNull('driver_id')
            ->count();

        return $this->ResponseOk('Dashboard livreur', [
            'active_orders' => $activeOrders,
            'active_orders_count' => $activeOrders->count(),
            'available_orders_count' => $availableOrdersCount,
            'today' => [
                'earnings' => $todayEarnings,
                'deliveries' => $todayDeliveries,
            ],
            'this_week' => [
                'earnings' => $weekEarnings,
            ],
            'rating' => round($averageRating, 1),
            'vehicle' => $user->vehicles()->where('is_active', true)->first(),
            'is_available' => $user->is_available_for_delivery ?? false,
        ]);
    }

    /**
     * Dashboard pour le client
     */
    private function clientDashboard($user)
    {
        // Commandes en cours
        $activeOrders = Order::where('client_id', $user->id)
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->with(['driver', 'category'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Historique des commandes (5 dernières)
        $recentOrders = Order::where('client_id', $user->id)
            ->whereIn('status', ['delivered', 'cancelled'])
            ->with(['driver', 'category'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Total dépensé
        $totalSpent = Order::where('client_id', $user->id)
            ->where('status', 'delivered')
            ->sum('total_fee');

        // Nombre total de commandes
        $totalOrders = Order::where('client_id', $user->id)->count();

        // Commandes ce mois-ci
        $ordersThisMonth = Order::where('client_id', $user->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // Promotions disponibles
        $availablePromotions = Promotion::where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now())
            ->where(function ($query) use ($user) {
                $query->whereNull('usage_limit')
                    ->orWhereRaw('used_count < usage_limit');
            })
            ->limit(3)
            ->get(['id', 'code', 'name', 'discount_type', 'discount_value', 'min_order_amount']);

        return $this->ResponseOk('Dashboard client', [
            'active_orders' => $activeOrders,
            'active_orders_count' => $activeOrders->count(),
            'recent_orders' => $recentOrders,
            'statistics' => [
                'total_orders' => $totalOrders,
                'total_spent' => $totalSpent,
                'orders_this_month' => $ordersThisMonth,
            ],
            'available_promotions' => $availablePromotions,
            'saved_addresses_count' => 0, // À implémenter
            'favorite_drivers_count' => 0, // À implémenter
        ]);
    }

    /**
     * Récupérer les paramètres de l'application
     */
    public function settings()
    {
        $settings = Cache::remember('app_settings', 86400, function () {
            return [
                'app_name' => config('app.name', 'LivraGo'),
                'version' => config('app.version', '1.0.0'),
                'currency' => 'XAF',
                'currency_symbol' => 'FCFA',
                'base_fee' => 1000,
                'fee_per_km' => 150,
                'min_order_amount' => 500,
                'contact' => [
                    'phone' => '+241 123 456 789',
                    'email' => 'support@livrago.ga',
                    'whatsapp' => '+241 123 456 789',
                ],
                'social_links' => [
                    'facebook' => 'https://facebook.com/livrago',
                    'instagram' => 'https://instagram.com/livrago',
                    'twitter' => 'https://twitter.com/livrago',
                ],
                'app_links' => [
                    'android' => 'https://play.google.com/store/apps/livrago',
                    'ios' => 'https://apps.apple.com/app/livrago',
                ],
                'terms_url' => '/terms',
                'privacy_url' => '/privacy',
            ];
        });

        return $this->ResponseOk('Paramètres de l\'application', $settings);
    }
}
