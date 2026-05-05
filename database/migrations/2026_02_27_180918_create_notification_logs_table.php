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
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('subscription_id')->constrained('push_subscriptions')->onDelete('cascade');
            $table->foreignUuid('template_id')->nullable()->constrained('notification_templates')->onDelete('set null');
            $table->uuid('batch_id')->index(); // Pour regrouper une campagne d'envoi
            $table->string('status'); // 'pending', 'sent', 'failed'
            $table->text('error_message')->nullable(); // Pourquoi l'envoi a échoué
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('clicked_at')->nullable(); // Tracking : l'utilisateur a cliqué ?
            $table->json('provider_response')->nullable(); // Réponse brute de FCM
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
