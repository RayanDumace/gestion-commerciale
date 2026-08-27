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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable(); // Utilisateur qui a effectué l'action
            $table->string('action', 50); // Action effectuée (ex: 'created', 'updated', 'deleted')
            $table->string('model_type', 100)->nullable(); // Type de modèle (ex: 'App\Models\Banque')
            $table->unsignedBigInteger('model_id')->nullable(); // ID du modèle affecté
            $table->string('resource', 50)->nullable(); // Ressource affectée (ex: 'banque', 'commercial')
            $table->text('description')->nullable(); // Description de l'action
            $table->json('properties')->nullable(); // Propriétés supplémentaires (ancien/nouveau état)
            $table->string('ip_address')->nullable(); // Adresse IP
            $table->string('user_agent')->nullable(); // User Agent du navigateur
            $table->string('route')->nullable(); // Route utilisée
            $table->string('method')->nullable(); // Méthode HTTP (GET, POST, etc.)
            $table->timestamp('performed_at')->useCurrent(); // Date/heure de l'action
            $table->timestamps();

            // Contrainte de clé étrangère
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

            // Index pour optimiser les requêtes
            $table->index(['user_id', 'performed_at']);
            $table->index(['model_type', 'model_id']);
            $table->index(['action', 'resource']);
            $table->index('performed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
