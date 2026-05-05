<?php

namespace App\Http\Resources;

use App\Http\Resources\DriverVehicleResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'profile_photo_url' => $this->profile_photo_url,
            'profile_photo_path' => $this->profile_photo_path,

            // Statuts
            'status' => [
                'is_active' => $this->is_active,
                'is_approved' => $this->is_approved,
                'is_banned' => $this->is_banned,
                'is_verified' => $this->hasVerifiedEmail(),
                'email_verified_at' => $this->email_verified_at,
                'is_deleted' => $this->trashed(),
            ],

            // Rôles
            'roles' => $this->whenLoaded('roles', fn() => $this->getRoleNames()),
            'permissions' => $this->whenLoaded('permissions', fn() => $this->getAllPermissions()->pluck('name')),

            // Relations
            'country' => new CountryResource($this->whenLoaded('country')),
            'preferred_currency' => new CurrencyResource($this->whenLoaded('preferredCurrency')),
            'wallet' => new WalletResource($this->whenLoaded('wallet')),

            // Statistiques LivraGo
            'stats' => [
                // En tant que client
                'as_client' => [
                    'total_orders' => $this->orders_as_client_count ?? 0,
                    'total_spent' => $this->total_spent_as_client ?? 0,
                    'average_rating' => $this->client_average_rating ?? 0,
                ],
                // En tant que livreur
                'as_driver' => $this->hasRole('driver') ? [
                    'total_deliveries' => $this->orders_as_driver_count ?? 0,
                    'total_earnings' => $this->total_earnings_as_driver ?? 0,
                    'average_rating' => $this->driver_average_rating ?? 0,
                    'is_available' => $this->is_available_for_delivery ?? false,
                    'has_vehicle' => $this->vehicles_count > 0 ?? false,
                    'has_approved_documents' => $this->has_approved_documents ?? false,
                    'documents_status' => [
                        'id_card' => $this->getDocumentStatus('id_card'),
                        'driving_license' => $this->getDocumentStatus('driving_license'),
                        'vehicle_registration' => $this->getDocumentStatus('vehicle_registration'),
                        'profile_photo' => $this->getDocumentStatus('profile_photo'),
                    ],
                ] : null,
            ],

            // Véhicule (si livreur)
            'vehicle' => new DriverVehicleResource($this->whenLoaded('vehicles', function () {
                return $this->vehicles->where('is_active', true)->first();
            })),

            // Dates
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
