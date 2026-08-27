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
            // Ajouter des colonnes pour référencer différents types de documents
            $table->foreignId('bon_commande_id')->nullable()->after('facture_id')->constrained('bons_commande')->onDelete('set null');
            $table->foreignId('facture_normale_id')->nullable()->after('bon_commande_id')->constrained('factures')->onDelete('set null');
            
            // Type de document source (facture_vente_directe, bon_commande, facture_normale)
            $table->enum('type_document', ['facture_vente_directe', 'bon_commande', 'facture_normale'])->nullable()->after('facture_normale_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Supprimer les contraintes de clé étrangère
            $table->dropForeign(['bon_commande_id']);
            $table->dropForeign(['facture_normale_id']);
            
            // Supprimer les colonnes
            $table->dropColumn(['bon_commande_id', 'facture_normale_id', 'type_document']);
        });
    }
};
