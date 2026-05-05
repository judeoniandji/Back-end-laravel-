<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use Illuminate\Database\Seeder;

class DeliveryZoneSeeder extends Seeder
{
    public function run(): void
    {
        // Désactiver les événements
        DeliveryZone::unsetEventDispatcher();

        $zones = [
            // ========== LIBREVILLE ==========
            [
                'name' => 'Libreville Centre',
                'description' => 'Quartiers centraux de Libreville (Glass, Mont-Bouët, Louis)',
                'extra_fee' => 0,
                'sort_order' => 10,
                'coordinates' => json_encode([
                    'type' => 'Polygon',
                    'coordinates' => [[]] // À remplir avec les coordonnées réelles
                ]),
            ],
            [
                'name' => 'Libreville Nord',
                'description' => 'Quartiers nord (Batterie IV, Nzeng-Ayong, Lalala)',
                'extra_fee' => 300,
                'sort_order' => 20,
            ],
            [
                'name' => 'Libreville Est',
                'description' => 'Quartiers est (Alibandeng, Andong, Okala)',
                'extra_fee' => 300,
                'sort_order' => 30,
            ],
            [
                'name' => 'Libreville Sud',
                'description' => 'Quartiers sud (Akébé, Angondjé, Sogara)',
                'extra_fee' => 400,
                'sort_order' => 40,
            ],

            // ========== PÉRIPHÉRIE ==========
            [
                'name' => 'Owendo',
                'description' => 'Zone d\'Owendo (gare ferroviaire, port)',
                'extra_fee' => 500,
                'sort_order' => 50,
            ],
            [
                'name' => 'Akanda',
                'description' => 'Zone d\'Akanda (Ntoum, Kinguélé)',
                'extra_fee' => 750,
                'sort_order' => 60,
            ],
            [
                'name' => 'Ntoum',
                'description' => 'Zone de Ntoum (à 50km de Libreville)',
                'extra_fee' => 1500,
                'sort_order' => 70,
            ],

            // ========== EXTENSION PROGRESSIVE ==========
            [
                'name' => 'Port-Gentil',
                'description' => 'Zone de Port-Gentil (disponible prochainement)',
                'extra_fee' => 0,
                'sort_order' => 80,
                'is_active' => false,
            ],
            [
                'name' => 'Franceville',
                'description' => 'Zone de Franceville (disponible prochainement)',
                'extra_fee' => 0,
                'sort_order' => 90,
                'is_active' => false,
            ],
        ];

        $created = 0;
        $updated = 0;

        foreach ($zones as $zoneData) {
            $existingZone = DeliveryZone::where('name', $zoneData['name'])->first();

            if (!$existingZone) {
                DeliveryZone::create([
                    'name' => $zoneData['name'],
                    'description' => $zoneData['description'] ?? null,
                    'extra_fee' => $zoneData['extra_fee'],
                    'coordinates' => $zoneData['coordinates'] ?? null,
                    'sort_order' => $zoneData['sort_order'],
                    'is_active' => $zoneData['is_active'] ?? true,
                ]);
                $created++;
                $this->command->info("✓ Zone créée: {$zoneData['name']} (+{$zoneData['extra_fee']} XAF)");
            } else {
                $existingZone->update([
                    'description' => $zoneData['description'] ?? $existingZone->description,
                    'extra_fee' => $zoneData['extra_fee'],
                    'sort_order' => $zoneData['sort_order'],
                    'is_active' => $zoneData['is_active'] ?? $existingZone->is_active,
                ]);
                $updated++;
                $this->command->line("✓ Zone mise à jour: {$zoneData['name']}");
            }
        }

        $this->command->newLine();
        $this->command->info("✅ Zones de livraison LivraGo : {$created} créées, {$updated} mises à jour");
        $this->command->info("📍 Total zones actives : " . DeliveryZone::where('is_active', true)->count());

        // Afficher le récapitulatif des frais
        $this->command->newLine();
        $this->command->info("📊 Récapitulatif des frais par zone :");
        $activeZones = DeliveryZone::where('is_active', true)->orderBy('extra_fee')->get();
        foreach ($activeZones as $zone) {
            $this->command->line("   • {$zone->name} : +{$zone->extra_fee} XAF");
        }
    }
}
