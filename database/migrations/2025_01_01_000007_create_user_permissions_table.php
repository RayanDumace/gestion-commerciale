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
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
            $table->boolean('granted')->default(true); // true = accordé, false = refusé
            $table->unsignedBigInteger('assigned_by')->nullable(); // Qui a assigné cette permission
            $table->timestamp('assigned_at')->useCurrent(); // Date d'assignation
            $table->timestamp('expires_at')->nullable(); // Expiration optionnelle
            $table->json('metadata')->nullable(); // Données supplémentaires
            $table->timestamps();

            // Contraintes de clés étrangères
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('permission_id')->references('id')->on('permissions')->onDelete('cascade');
            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');

            // Index pour optimiser les requêtes
            $table->index(['user_id', 'permission_id']);
            $table->index(['assigned_by', 'assigned_at']);
            $table->unique(['user_id', 'permission_id']); // Éviter les doublons
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_permissions');
    }
};
