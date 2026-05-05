// database/migrations/2026_01_01_000011_create_ratings_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('rater_id');    // Celui qui note
            $table->uuid('rated_id');    // Celui qui est noté
            $table->enum('rater_type', ['client', 'driver']); // Type du noteur
            $table->enum('rated_type', ['client', 'driver']);  // Type du noté

            // Notes (1-5)
            $table->integer('rating')->unsigned()->default(5);
            $table->integer('punctuality')->unsigned()->nullable();     // Ponctualité (1-5)
            $table->integer('professionalism')->unsigned()->nullable(); // Professionnalisme (1-5)
            $table->integer('communication')->unsigned()->nullable();    // Communication (1-5)

            // Commentaire (optionnel)
            $table->text('comment')->nullable();

            // Réponse de l'utilisateur noté (optionnel)
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();

            // Status
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_approved')->default(true);

            $table->timestamps();

            // Foreign keys
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('rater_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('rated_id')->references('id')->on('users')->onDelete('cascade');

            // Indexes
            $table->index(['order_id', 'rater_id', 'rated_id']);
            $table->index('rater_id');
            $table->index('rated_id');
            $table->index('rating');
            $table->index('created_at');

            // Unique : une seule note par (commande, noteur, noté)
            $table->unique(['order_id', 'rater_id', 'rated_id'], 'unique_rating');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
