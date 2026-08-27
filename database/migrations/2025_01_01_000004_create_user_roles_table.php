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
        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('assigned_by')->nullable(); // Qui a assigné ce rôle
            $table->timestamp('assigned_at')->useCurrent(); // Date d'assignation
            $table->timestamp('expires_at')->nullable(); // Expiration optionnelle
            $table->boolean('is_active')->default(true); // Actif/inactif
            $table->json('metadata')->nullable(); // Données supplémentaires
            $table->timestamps();

            // Contraintes de clés étrangères
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');

            // Index pour optimiser les requêtes
            $table->index(['user_id', 'role_id']);
            $table->index(['assigned_by', 'assigned_at']);
            $table->unique(['user_id', 'role_id']); // Un utilisateur ne peut avoir qu'une fois le même rôle
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_roles');
    }
};
