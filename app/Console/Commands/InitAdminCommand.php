<?php

namespace App\Console\Commands;

use App\Models\ActorNegotiant;
use App\Models\ActorProducer;
use App\Models\ActorProfile;
use App\Models\ActorProvider;
use App\Models\ActorSupplier;
use App\Models\ActorTransporter;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitAdminCommand extends Command
{
    protected $signature = 'upesi:init-admin';
    protected $description = 'Initialise les rôles et génère 15 000 utilisateurs fictifs optimisés';

    public function handle()
    {
        set_time_limit(0); // Temps illimité pour la commande
        \App\Models\User::flushEventListeners(); // Désactive les emails/observers

        DB::transaction(function () {
            //Attribuer toutes les permissions au super admin
            // 1. Définition des rôles

            // 2. Création du Super Admin
            // $admin = User::updateOrCreate(
            //     ['email' => 'koviamendosse3@gmail.com'],
            //     [
            //         'id' => (string) Str::uuid(),
            //         'name' => 'Super Admin',
            //         'first_name' => 'Super',
            //         'last_name' => 'Admin',
            //         'phone' => '+24165956357',
            //         'password' => Hash::make('12345678'),
            //         'is_active' => true,
            //     ]
            // );
            // $admin->assignRole('super_admin');

            // 3. Génération optimisée des acteurs
            $this->generateActors('producer', 2, ActorProfile::class);
            $this->generateActors('negotiant', 2, ActorProfile::class);
            $this->generateActors('transporter', 2, ActorProfile::class);
            $this->generateActors('provider', 2, ActorProfile::class);
            $this->generateActors('supplier', 2, ActorProfile::class);
        });

        $this->info("Initialisation terminée avec succès !");
    }

    protected function generateActors(string $role, int $count, string $modelClass)
    {
        $this->info("Génération de $count utilisateurs pour le rôle : $role...");
        $roleModel = Role::where('name', $role)->first();

        // On génère par paquets pour éviter la saturation
        $chunkSize = 500;
        $chunks = ceil($count / $chunkSize);

        for ($chunk = 0; $chunk < $chunks; $chunk++) {
            for ($i = 0; $i < $chunkSize; $i++) {
                // Création avec un email unique garanti par le timestamp et l'index
                $email = "{$role}_" . uniqid() . "_" . ($chunk * $chunkSize + $i) . "@upesi-system.com";

                $user = User::factory()->create([
                    'email' => $email,
                ]);

                $user->assignRole($roleModel);
                // $modelClass::factory()->create(['user_id' => $user->id]);
            }
        }
    }
}
