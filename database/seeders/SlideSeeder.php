<?php

namespace Database\Seeders;

use App\Models\Slide;
use Illuminate\Database\Seeder;

class SlideSeeder extends Seeder
{
    public function run(): void
    {
        $slides = [
            [
                'title' => 'Livraison rapide à Libreville',
                'sub_title' => 'Vos colis livrés en moins de 30 min',
                'image_path' => 'slides/slide1.webp',
                'button_text' => 'Commander',
                'link_type' => 'order',
                'button_color' => '#FF6B00', // Orange LivraGo
                'button_text_color' => '#ffffff',
                'is_active' => true,
            ],
            [
                'title' => 'Nourriture & Repas',
                'sub_title' => 'Commandez vos plats préférés',
                'image_path' => 'slides/slide2.webp',
                'button_text' => 'Je commande',
                'link_type' => 'service',
                'link_url' => 'food', // slug pour service nourriture
                'button_color' => '#FF6B00',
                'button_text_color' => '#ffffff',
                'is_active' => true,
            ],
            [
                'title' => 'Shopping & Courses',
                'sub_title' => 'Faites-vous livrer vos achats',
                'image_path' => 'slides/slide3.webp',
                'button_text' => 'En savoir plus',
                'link_type' => 'service',
                'link_url' => 'shopping',
                'button_color' => '#FF6B00',
                'button_text_color' => '#ffffff',
                'is_active' => true,
            ],
            [
                'title' => 'Devenez Livreur',
                'sub_title' => 'Gagnez de l\'argent avec LivraGo',
                'image_path' => 'slides/slide4.webp',
                'button_text' => 'Postuler',
                'link_type' => 'external',
                'link_url' => 'https://livrago.ga/devenir-livreur',
                'button_color' => '#2E7D32', // Vert pour opportunité
                'button_text_color' => '#ffffff',
                'is_active' => true,
            ],
            [
                'title' => 'Suivi en temps réel',
                'sub_title' => 'Sachez où est votre livreur',
                'image_path' => 'slides/slide5.webp',
                'button_text' => 'Télécharger',
                'link_type' => 'external',
                'link_url' => 'https://livrago.ga/app',
                'button_color' => '#FF6B00',
                'button_text_color' => '#ffffff',
                'is_active' => true,
            ],
        ];

        foreach ($slides as $slide) {
            Slide::updateOrCreate(
                ['title' => $slide['title']],
                $slide
            );
        }
    }
}
