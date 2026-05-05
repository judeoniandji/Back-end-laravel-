<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Désactiver les événements
        Category::unsetEventDispatcher();

        $categories = [
            // ========== SERVICE COLIS ==========
            [
                'name' => 'Colis Express',
                'description' => 'Livraison rapide de colis et documents en ville',
                'icon' => '📦',
                'sort_order' => 10,
            ],
            [
                'name' => 'Colis Standard',
                'description' => 'Livraison économique de colis',
                'icon' => '📬',
                'sort_order' => 20,
            ],
            [
                'name' => 'Colis Volumineux',
                'description' => 'Livraison d\'objets volumineux ou lourds',
                'icon' => '🚛',
                'sort_order' => 30,
            ],

            // ========== SERVICE NOURRITURE ==========
            [
                'name' => 'Repas préparés',
                'description' => 'Livraison de plats cuisinés et repas chauds',
                'icon' => '🍔',
                'sort_order' => 40,
            ],
            [
                'name' => 'Pâtisseries & Desserts',
                'description' => 'Livraison de gâteaux, pâtisseries et douceurs',
                'icon' => '🍰',
                'sort_order' => 50,
            ],
            [
                'name' => 'Boissons',
                'description' => 'Livraison de boissons chaudes, froides et jus',
                'icon' => '🥤',
                'sort_order' => 60,
            ],

            // ========== SERVICE SHOPPING ==========
            [
                'name' => 'Courses Supermarché',
                'description' => 'Faites livrer vos courses du supermarché',
                'icon' => '🛒',
                'sort_order' => 70,
            ],
            [
                'name' => 'Pharmacie',
                'description' => 'Livraison de médicaments et produits de santé',
                'icon' => '💊',
                'sort_order' => 80,
            ],
            [
                'name' => 'Boutiques & Commerces',
                'description' => 'Livraison de produits de boutiques locales',
                'icon' => '🏪',
                'sort_order' => 90,
            ],
            [
                'name' => 'Cadeaux & Fleurs',
                'description' => 'Livraison de cadeaux, fleurs et attentions',
                'icon' => '🎁',
                'sort_order' => 100,
            ],
        ];

        $created = 0;
        $updated = 0;

        foreach ($categories as $categoryData) {
            $existingCategory = Category::where('slug', Str::slug($categoryData['name']))->first();

            if (!$existingCategory) {
                Category::create([
                    'name' => $categoryData['name'],
                    'slug' => Str::slug($categoryData['name']),
                    'description' => $categoryData['description'],
                    'icon' => $categoryData['icon'],
                    'sort_order' => $categoryData['sort_order'],
                    'is_active' => true,
                ]);
                $created++;
                $this->command->info("✓ Catégorie créée: {$categoryData['name']}");
            } else {
                // Mise à jour si besoin
                $existingCategory->update([
                    'description' => $categoryData['description'],
                    'icon' => $categoryData['icon'],
                    'sort_order' => $categoryData['sort_order'],
                    'is_active' => true,
                ]);
                $updated++;
                $this->command->line("✓ Catégorie mise à jour: {$categoryData['name']}");
            }
        }

        $this->command->newLine();
        $this->command->info("✅ Catégories LivraGo : {$created} créées, {$updated} mises à jour");
        $this->command->info("📊 Total dans la base : " . Category::count());
    }
}
