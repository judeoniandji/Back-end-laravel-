<?php


use App\Http\Controllers\Api\LegalController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\DriverController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RatingController;
use App\Http\Controllers\Api\V1\ZoneController;
use App\Http\Controllers\Api\V1V1\AboutController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// Versioning API [citation:4]
Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        require __DIR__ . '/auth.php';
    });

    // 🏠 PAGE D'ACCUEIL - UNE SEULE REQUÊTE
    Route::get('/home', [HomeController::class, 'index']);

    // routes/api.php

    Route::get('/legal/{slug}', [LegalController::class, 'show']);
    // Products
    Route::get('/about/team', [AboutController::class, 'teamMembers']);

    // Données publiques
    Route::get('/zones', [ZoneController::class, 'index']);
    Route::get('/zones/{zone}', [ZoneController::class, 'show']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);

    // Auth routes (protégées)
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('auth/me', [UserController::class, 'me']);
        Route::middleware(['verified'])->group(function () {

            // ========== PROFIL (commun à tous) ==========
            Route::get('/profile', [ProfileController::class, 'show']);
            Route::put('/profile', [ProfileController::class, 'update']);
            Route::post('/profile/image', [ProfileController::class, 'uploadImage']);
            Route::put('/profile/password', [ProfileController::class, 'updatePassword']);
            Route::delete('/profile', [ProfileController::class, 'destroy']);

            // ========== COMMANDES (unifié) ==========
            // Lister selon le rôle (client: ses commandes | driver: ses livraisons)
            Route::get('/orders', [OrderController::class, 'index']);
            Route::get('/orders/{order}', [OrderController::class, 'show']);
            Route::post('/orders', [OrderController::class, 'store']);           // Client only
            Route::put('/orders/{order}', [OrderController::class, 'update']);   // Client only (pending)
            Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']); // Client or Driver

            // Actions livreur sur commande (Driver only)
            Route::post('/orders/{order}/accept', [OrderController::class, 'accept']);
            Route::post('/orders/{order}/pickup', [OrderController::class, 'pickup']);
            Route::post('/orders/{order}/in-transit', [OrderController::class, 'inTransit']);
            Route::post('/orders/{order}/deliver', [OrderController::class, 'deliver']);

            // Localisation en temps réel (Driver only)
            Route::post('/orders/{order}/location', [OrderController::class, 'updateLocation']);

            // ========== NOTES (unifié - client et driver peuvent noter) ==========
            Route::post('/orders/{order}/rate', [RatingController::class, 'store']);
            Route::get('/orders/{order}/ratings', [RatingController::class, 'index']);
            Route::put('/ratings/{rating}', [RatingController::class, 'update']);
            Route::post('/ratings/{rating}/respond', [RatingController::class, 'respond']);

            // ========== ROUTES SPÉCIFIQUES CLIENT ==========
            Route::middleware(['role:client'])->prefix('client')->group(function () {
                Route::get('/orders/history', [ClientController::class, 'orderHistory']);
                Route::get('/statistics', [ClientController::class, 'statistics']);

                // Favoris (adresses fréquentes)
                Route::get('/favorites', [ClientController::class, 'favorites']);
                Route::post('/favorites', [ClientController::class, 'addFavorite']);
                Route::delete('/favorites/{favorite}', [ClientController::class, 'removeFavorite']);

                // Moyens de paiement sauvegardés
                Route::get('/payment-methods', [ClientController::class, 'paymentMethods']);
                Route::post('/payment-methods', [ClientController::class, 'savePaymentMethod']);
                Route::delete('/payment-methods/{id}', [ClientController::class, 'deletePaymentMethod']);
            });

            // ========== ROUTES SPÉCIFIQUES DRIVER ==========
            Route::middleware(['role:driver'])->prefix('driver')->group(function () {
                // Commandes disponibles
                Route::get('/available-orders', [DriverController::class, 'availableOrders']);

                // Documents
                Route::get('/documents', [DriverController::class, 'documents']);
                Route::post('/documents', [DriverController::class, 'uploadDocument']);
                Route::delete('/documents/{document}', [DriverController::class, 'deleteDocument']);

                // Véhicule
                Route::get('/vehicle', [DriverController::class, 'getVehicle']);
                Route::post('/vehicle', [DriverController::class, 'createVehicle']);
                Route::put('/vehicle', [DriverController::class, 'updateVehicle']);

                // Statistiques et gains
                Route::get('/statistics', [DriverController::class, 'statistics']);
                Route::get('/earnings', [DriverController::class, 'earnings']);
                Route::get('/earnings/history', [DriverController::class, 'earningsHistory']);

                // Disponibilité
                Route::post('/availability', [DriverController::class, 'setAvailability']);
                Route::get('/availability', [DriverController::class, 'getAvailability']);

                // Avis reçus
                Route::get('/ratings', [DriverController::class, 'ratings']);

                // Performances
                Route::get('/performance', [DriverController::class, 'performance']);
            });

            // ========== ROUTES COMMUNES (selon permission) ==========
            // Route::get('/notifications', [NotificationController::class, 'index']);
            // Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
            // Route::post('/notifications/mark-all', [NotificationController::class, 'markAllAsRead']);
        });
    });

    // Webhooks (publics)
    Route::post('/payment/webhook/{gateway}', [PaymentController::class, 'webhook'])
        ->name('payment.webhook');

    // 🌍 RESSOURCES ANNEXES (avec cache long)
    // api.php
    Route::prefix('locations')->group(function () {
        // Récupérer tous les pays
        Route::get('/countries', [LocationController::class, 'getCountries']);
        // Récupérer les états d'un pays spécifique
        Route::get('/countries/{countryId}/states', [LocationController::class, 'getStatesByCountry']);
        // OPTIONNEL: Pays avec ses états en une requête
        Route::get('/countries/{countryId}/with-states', [LocationController::class, 'getCountryWithStates']);
        // Version tout-en-un (recommandée pour votre frontend)
        Route::get('/locations', [LocationController::class, 'getLocations']);
    });
});
