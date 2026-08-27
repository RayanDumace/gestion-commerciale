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
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Nom technique (ex: 'view.banque')
            $table->string('display_name'); // Nom d'affichage (ex: 'Voir Banque')
            $table->string('module', 50)->nullable(); // Module (ex: 'banque', 'commercial')
            $table->string('action', 50)->nullable(); // Action (ex: 'view', 'create', 'edit', 'delete')
            $table->string('resource', 50)->nullable(); // Ressource (ex: 'banque', 'commerciaux')
            $table->text('description')->nullable(); // Description de la permission
            $table->boolean('is_system')->default(false); // Permissions système
            $table->boolean('is_active')->default(true); // Actif/inactif
            $table->json('metadata')->nullable(); // Données supplémentaires
            $table->timestamps();

            // Index pour optimiser les requêtes
            $table->index(['module', 'action', 'resource']);
            $table->index(['is_active', 'is_system']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
