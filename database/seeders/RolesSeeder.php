<?php

namespace Database\Seeders;

use Spatie\Permission\Models\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            // ========== RÔLES ADMINISTRATIFS ==========
            'super_admin' => [
                'display_name' => 'Super Administrateur',
                'description' => 'Accès total à la plateforme. Gère les admins, les livreurs, les clients et toutes les configurations.',
                'guard_name' => 'web',
            ],
            'admin' => [
                'display_name' => 'Administrateur',
                'description' => 'Gestion quotidienne : validation des livreurs, modération des utilisateurs, supervision des commandes.',
                'guard_name' => 'web',
            ],

            // ========== RÔLES UTILISATEURS ==========
            'driver' => [
                'display_name' => 'Livreur',
                'description' => 'Livreur partenaire. Accepte les commandes, effectue les livraisons, gère ses documents.',
                'guard_name' => 'web',
            ],
            'client' => [
                'display_name' => 'Client',
                'description' => 'Utilisateur final. Crée des commandes, suit ses livraisons, note les livreurs.',
                'guard_name' => 'web',
            ],
        ];

        $created = 0;
        $updated = 0;

        foreach ($roles as $name => $data) {
            $existingRole = Role::where('name', $name)
                ->where('guard_name', $data['guard_name'])
                ->first();

            if (!$existingRole) {
                Role::create([
                    'name' => $name,
                    'guard_name' => $data['guard_name'],
                    'display_name' => $data['display_name'],
                    'description' => $data['description'],
                ]);
                $created++;
                $this->command->info("✓ Rôle créé : {$data['display_name']} ({$name})");
            } else {
                $existingRole->update([
                    'display_name' => $data['display_name'],
                    'description' => $data['description'],
                ]);
                $updated++;
                $this->command->line("→ Rôle mis à jour : {$data['display_name']} ({$name})");
            }
        }

        $this->command->newLine();
        $this->command->info("✅ Rôles LivraGo : {$created} créés, {$updated} mis à jour");
        $this->command->info("📊 Total rôles disponibles : " . Role::count());

        // Afficher le récapitulatif
        $this->command->newLine();
        $this->command->info("📋 Récapitulatif des rôles :");
        $this->command->line("   🔴 Super Admin - Accès total");
        $this->command->line("   🟠 Admin - Gestion quotidienne");
        $this->command->line("   🟢 Driver - Livreur partenaire");
        $this->command->line("   🔵 Client - Utilisateur final");
    }
}
