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
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Supprimer la contrainte de clé étrangère existante
            $table->dropForeign(['facture_id']);

            // Recréer la colonne comme nullable
            $table->foreignId('facture_id')->nullable()->change();

            // Recréer la contrainte de clé étrangère comme nullable
            $table->foreign('facture_id')->references('id')->on('facture_vente_directs')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Supprimer la contrainte de clé étrangère nullable
            $table->dropForeign(['facture_id']);

            // Recréer la colonne comme non-nullable
            $table->foreignId('facture_id')->nullable(false)->change();

            // Recréer la contrainte de clé étrangère comme non-nullable
            $table->foreign('facture_id')->references('id')->on('facture_vente_directs')->onDelete('cascade');
        });
    }
};
