<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug'); // ex: 'order_confirmed'
            $table->string('title');
            $table->text('body');
            $table->string('icon_url')->nullable(); // Icône de l'app ou du prestataire
            $table->string('image_url')->nullable(); // Image "banner" riche (push)
            $table->string('action_url')->nullable(); // URL de redirection deep-link
            $table->string('priority')->default('normal'); // 'normal' ou 'high' pour réveiller le téléphone
            $table->json('payload')->nullable(); // Données techniques supplémentaires
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
