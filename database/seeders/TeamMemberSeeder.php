<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;

class TeamMemberSeeder extends Seeder
{
    public function run(): void
    {
        $members = [
            [
                'first_name' => 'Christ',
                'last_name' => 'MBADINGA',
                'role' => 'Fondateur & CEO',
                'bio' => '<p>Diplômé en logistique et transport, Christ a passé 8 ans à travailler dans le secteur de la livraison à Libreville avant de fonder LivraGo.</p>
<p>Sa vision : digitaliser et optimiser la livraison au Gabon pour créer des emplois et connecter efficacement les commerçants, livreurs et clients. Passionné par l\'innovation locale, il a déjà formé plus de 200 livreurs aux bonnes pratiques.</p>',
                'email' => 'christ.mbadinga@livrago.ga',
                'phone' => '+241 07 89 00 11',
                'linkedin_url' => 'https://linkedin.com/in/christmbadinga',
                'twitter_url' => 'https://twitter.com/livragogo',
                'photo_path' => 'images/team/christ-mbadinga.jpg',
                'sort_order' => 10,
            ],
            [
                'first_name' => 'Laura',
                'last_name' => 'MOMBO',
                'role' => 'Directrice Technique (CTO)',
                'bio' => '<p>Laura est une experte en développement de plateformes digitales avec 7 ans d\'expérience dans la tech. Elle a travaillé pour plusieurs startups innovantes à Douala et Abidjan avant de rejoindre l\'aventure LivraGo.</p>
<p>Passionnée par l\'utilisation de la technologie pour résoudre des problèmes concrets au Gabon, elle supervise le développement de toutes nos fonctionnalités et s\'assure que la plateforme reste accessible même dans les zones à faible connectivité.</p>',
                'email' => 'laura.mombo@livrago.ga',
                'phone' => '+241 05 67 89 01',
                'linkedin_url' => 'https://linkedin.com/in/lauramombo',
                'twitter_url' => 'https://twitter.com/livragotech',
                'photo_path' => 'images/team/laura-mombo.jpg',
                'sort_order' => 20,
            ],
            [
                'first_name' => 'Marc',
                'last_name' => 'NKOGHE',
                'role' => 'Directeur des Opérations',
                'bio' => '<p>Ancien responsable logistique chez un grand distributeur à Libreville, Marc connaît parfaitement les défis de la livraison au Gabon : trafic, zones difficiles d\'accès, horaires adaptés.</p>
<p>Il est responsable de la relation avec nos livreurs partenaires, de la qualité du service et de l\'expansion de LivraGo dans toutes les zones du Grand Libreville et au-delà.</p>',
                'email' => 'marc.nkoghe@livrago.ga',
                'phone' => '+241 06 78 90 12',
                'linkedin_url' => 'https://linkedin.com/in/marcnkoghe',
                'twitter_url' => null,
                'photo_path' => 'images/team/marc-nkoghe.jpg',
                'sort_order' => 30,
            ],
            [
                'first_name' => 'Fatima',
                'last_name' => 'ABDERAMANE',
                'role' => 'Responsable Marketing & Communauté',
                'bio' => '<p>Fatima est spécialiste du marketing digital et des réseaux sociaux. Elle a travaillé pour plusieurs marques locales et internationales avant de rejoindre LivraGo.</p>
<p>Sa mission : faire connaître LivraGo auprès des commerçants et des clients gabonais, et construire une communauté engagée autour de la livraison nouvelle génération.</p>',
                'email' => 'fatima.abderamane@livrago.ga',
                'phone' => '+241 07 12 34 56',
                'linkedin_url' => 'https://linkedin.com/in/fatimaabderamane',
                'twitter_url' => 'https://twitter.com/livragomarketing',
                'photo_path' => 'images/team/fatima-abderamane.jpg',
                'sort_order' => 40,
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($members as $member) {
            $fullName = $member['first_name'] . ' ' . $member['last_name'];
            $exists = TeamMember::where('first_name', $member['first_name'])
                ->where('last_name', $member['last_name'])
                ->exists();

            if (!$exists) {
                TeamMember::create([
                    'first_name' => $member['first_name'],
                    'last_name' => $member['last_name'],
                    'role' => $member['role'],
                    'bio' => $member['bio'],
                    'email' => $member['email'],
                    'phone' => $member['phone'],
                    'linkedin_url' => $member['linkedin_url'] ?? null,
                    'twitter_url' => $member['twitter_url'] ?? null,
                    'facebook_url' => $member['facebook_url'] ?? null,
                    'photo_path' => $member['photo_path'] ?? null,
                    'sort_order' => $member['sort_order'],
                    'is_active' => true,
                ]);
                $created++;
                $this->command->info("✓ Membre créé: {$fullName}");
            } else {
                $skipped++;
                $this->command->warn("→ Membre ignoré (existant): {$fullName}");
            }
        }

        $this->command->info("✅ Équipe LivraGo : {$created} membres créés, {$skipped} membres existants conservés");
    }
}
