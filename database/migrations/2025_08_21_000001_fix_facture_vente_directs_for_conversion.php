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
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            // Ajouter les champs manquants pour la conversion
            $table->unsignedBigInteger('vendeur_id')->nullable()->after('commercial_id');
            $table->unsignedBigInteger('mode_paiement_id')->nullable()->after('vendeur_id');
            $table->decimal('montant_ht', 15, 2)->default(0)->after('total_ht');
            $table->decimal('montant_tva', 15, 2)->default(0)->after('montant_ht');
            $table->decimal('montant_ttc', 15, 2)->default(0)->after('montant_tva');
            $table->text('conditions_paiement')->nullable()->after('commentaire');
            $table->unsignedBigInteger('source_bordereau_id')->nullable()->after('conditions_paiement');
            
            // Ajouter les contraintes de clé étrangère
            $table->foreign('vendeur_id')->references('id')->on('vendeurs')->onDelete('set null');
            $table->foreign('mode_paiement_id')->references('id')->on('mode_paiements')->onDelete('set null');
            $table->foreign('source_bordereau_id')->references('id')->on('bordereaux_livraison')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            // Supprimer les contraintes de clé étrangère
            $table->dropForeign(['vendeur_id']);
            $table->dropForeign(['mode_paiement_id']);
            $table->dropForeign(['source_bordereau_id']);
            
            // Supprimer les colonnes ajoutées
            $table->dropColumn([
                'vendeur_id',
                'mode_paiement_id',
                'montant_ht',
                'montant_tva',
                'montant_ttc',
                'conditions_paiement',
                'source_bordereau_id'
            ]);
        });
    }
};
