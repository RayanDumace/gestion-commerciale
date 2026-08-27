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
        Schema::table('livraisons', function (Blueprint $table) {
            // Supprimer toutes les contraintes de clé étrangère existantes
            try {
                $table->dropForeign(['client_id']);
            } catch (\Exception $e) {
                // La contrainte n'existe pas
            }

            try {
                $table->dropForeign(['transporteur_id']);
            } catch (\Exception $e) {
                // La contrainte n'existe pas
            }

            try {
                $table->dropForeign(['bordereau_id']);
            } catch (\Exception $e) {
                // La contrainte n'existe pas
            }
        });

        // Recréer les contraintes correctement
        Schema::table('livraisons', function (Blueprint $table) {
            // Contrainte pour client_id
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');

            // Contrainte pour transporteur_id
            $table->foreign('transporteur_id')->references('id')->on('transporteurs')->onDelete('set null');

            // Contrainte pour bordereau_id
            $table->foreign('bordereau_id')->references('id')->on('bordereaux_livraison')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('livraisons', function (Blueprint $table) {
            // Supprimer les contraintes
            $table->dropForeign(['client_id']);
            $table->dropForeign(['transporteur_id']);
            $table->dropForeign(['bordereau_id']);
        });
    }
};
