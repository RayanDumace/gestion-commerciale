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
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Nom technique du rôle (ex: 'super_admin')
            $table->string('display_name'); // Nom d'affichage (ex: 'Super Administrateur')
            $table->text('description')->nullable(); // Description du rôle
            $table->unsignedBigInteger('parent_id')->nullable(); // Pour la hiérarchie des rôles
            $table->integer('level')->default(0); // Niveau dans la hiérarchie (0 = racine)
            $table->boolean('is_system')->default(false); // Rôles système (non supprimables)
            $table->boolean('is_active')->default(true); // Actif/inactif
            $table->json('metadata')->nullable(); // Données supplémentaires
            $table->timestamps();

            // Index pour optimiser les requêtes
            $table->index(['parent_id', 'level']);
            $table->index(['is_active', 'is_system']);

            // Contrainte de clé étrangère pour la hiérarchie
            $table->foreign('parent_id')->references('id')->on('roles')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
