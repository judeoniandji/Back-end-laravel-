<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Country;
use App\Models\Currency;
use App\Models\User;
use App\Traits\ResponseFormat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    use ResponseFormat;

    /**
     * Afficher le profil de l'utilisateur connecté
     */
    public function show(Request $request)
    {
        $user = $request->user();

        // Charger les relations nécessaires
        $user->load(['country', 'preferredCurrency', 'wallet', 'kyc', 'vehicles']);

        // Ajouter les statistiques calculées
        $user->orders_as_client_count = $user->ordersAsClient()->count();
        $user->total_spent_as_client = $user->ordersAsClient()
            ->where('status', 'delivered')
            ->sum('total_fee');
        $user->client_average_rating = $user->getClientAverageRatingAttribute();

        if ($user->hasRole('driver')) {
            $user->orders_as_driver_count = $user->ordersAsDriver()
                ->where('status', 'delivered')
                ->count();
            $user->total_earnings_as_driver = $user->ordersAsDriver()
                ->where('status', 'delivered')
                ->sum('driver_earnings');
            $user->driver_average_rating = $user->getDriverAverageRatingAttribute();
            $user->is_available_for_delivery = $user->is_available_for_delivery ?? false;
            $user->vehicles_count = $user->vehicles()->count();
            $user->has_approved_documents = $user->documents()
                ->where('status', 'approved')
                ->exists();
        }

        return $this->ResponseOk('Profil récupéré avec succès', new UserResource($user));
    }

    /**
     * Mettre à jour le profil
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'email' => [
                'sometimes',
                'email',
                Rule::unique('users')->ignore($user->id)
            ],
            'phone' => [
                'sometimes',
                'string',
                Rule::unique('users')->ignore($user->id)
            ],
            'country_id' => 'sometimes|exists:countries,id',
            'preferred_currency_id' => 'sometimes|exists:currencies,id',
        ]);

        $user->update($validated);

        return $this->ResponseOk('Profil mis à jour avec succès', new UserResource($user->fresh()));
    }

    /**
     * Upload de la photo de profil
     */
    public function uploadImage(Request $request)
    {
        $validated = $request->validate([
            'image' => 'required|image|max:2048'
        ]);

        $user = $request->user();

        if ($request->hasFile('image')) {
            // Supprimer l'ancienne image si existe
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $path = $request->file('image')->store('profiles', 'public');
            $user->profile_photo_path = $path;
            $user->save();

            return $this->ResponseOk('Photo de profil mise à jour', [
                'profile_photo_url' => $user->profile_photo_url,
                'profile_photo_path' => $path
            ]);
        }

        return $this->ResponseERROR('Aucune image fournie');
    }

    /**
     * Supprimer la photo de profil
     */
    public function deleteImage(Request $request)
    {
        $user = $request->user();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
            $user->profile_photo_path = null;
            $user->save();
        }

        return $this->ResponseOk('Photo de profil supprimée');
    }

    /**
     * Changer le mot de passe
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed'
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return $this->ResponseERROR('Mot de passe actuel incorrect');
        }

        $user->password = Hash::make($validated['new_password']);
        $user->save();

        return $this->ResponseOk('Mot de passe mis à jour avec succès');
    }

    /**
     * Désactiver le compte
     */
    public function destroy(Request $request)
    {
        $user = $request->user();

        // Vérifier s'il y a des commandes en cours
        $hasActiveOrders = $user->ordersAsClient()
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->exists();

        if ($hasActiveOrders) {
            return $this->ResponseERROR('Vous ne pouvez pas supprimer votre compte car vous avez des commandes en cours');
        }

        // Vérifier s'il y a des livraisons en cours
        if ($user->hasRole('driver')) {
            $hasActiveDeliveries = $user->ordersAsDriver()
                ->whereNotIn('status', ['delivered', 'cancelled'])
                ->exists();

            if ($hasActiveDeliveries) {
                return $this->ResponseERROR('Vous ne pouvez pas supprimer votre compte car vous avez des livraisons en cours');
            }
        }

        $user->is_active = false;
        $user->save();

        // Révoquer tous les tokens
        $user->tokens()->delete();

        return $this->ResponseOk('Compte désactivé avec succès');
    }

    /**
     * Réactiver le compte
     */
    public function reactivate(Request $request)
    {
        $user = $request->user();

        $user->is_active = true;
        $user->save();

        return $this->ResponseOk('Compte réactivé avec succès');
    }

    /**
     * Obtenir les notifications de l'utilisateur
     */
    public function notifications(Request $request)
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return $this->ResponseOk('Notifications récupérées', [
            'data' => $notifications->items(),
            'unread_count' => $user->unreadNotifications->count(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ]
        ]);
    }

    /**
     * Marquer une notification comme lue
     */
    public function markNotificationAsRead($id, Request $request)
    {
        $user = $request->user();

        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();

        return $this->ResponseOk('Notification marquée comme lue');
    }

    /**
     * Marquer toutes les notifications comme lues
     */
    public function markAllNotificationsAsRead(Request $request)
    {
        $user = $request->user();
        $user->unreadNotifications->markAsRead();

        return $this->ResponseOk('Toutes les notifications ont été marquées comme lues');
    }

    /**
     * Obtenir les pays disponibles
     */
    public function countries(Request $request)
    {
        $countries = Country::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'phone_code', 'currency_id']);

        return $this->ResponseOk('Pays récupérés', $countries);
    }

    /**
     * Obtenir les devises disponibles
     */
    public function currencies(Request $request)
    {
        $currencies = Currency::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'symbol', 'exchange_rate']);

        return $this->ResponseOk('Devises récupérées', $currencies);
    }
}
