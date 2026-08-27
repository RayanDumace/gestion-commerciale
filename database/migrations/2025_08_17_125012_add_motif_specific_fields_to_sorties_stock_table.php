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
        Schema::table('sorties_stock', function (Blueprint $table) {
            // Champs spécifiques pour Livraison Client
            $table->string('client')->nullable();
            $table->string('numero_commande')->nullable();
            $table->date('date_commande')->nullable();
            $table->string('mode_livraison')->nullable();
            
            // Champs spécifiques pour Transfert
            $table->unsignedBigInteger('entrepot_destination')->nullable();
            $table->string('responsable_transfert')->nullable();
            $table->date('date_transfert')->nullable();
            $table->string('motif_transfert')->nullable();
            
            // Champs spécifiques pour Sortie pour usage interne
            $table->string('service_demandeur')->nullable();
            $table->string('responsable_service')->nullable();
            $table->string('type_usage')->nullable();
            $table->text('justification')->nullable();
            
            // Champs spécifiques pour Correction
            $table->string('type_correction')->nullable();
            $table->string('responsable_correction')->nullable();
            $table->date('date_constat')->nullable();
            $table->text('commentaire_correction')->nullable();
            
            // Champs spécifiques pour Vente Direct
            $table->string('numero_facture')->nullable();
            $table->date('date_facture')->nullable();
            $table->string('mode_paiement')->nullable();
            
            // Clé étrangère pour entrepot_destination
            $table->foreign('entrepot_destination')->references('id')->on('agences')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sorties_stock', function (Blueprint $table) {
            // Supprimer la clé étrangère d'abord
            $table->dropForeign(['entrepot_destination']);
            
            // Supprimer tous les champs ajoutés
            $table->dropColumn([
                'client',
                'numero_commande',
                'date_commande',
                'mode_livraison',
                'entrepot_destination',
                'responsable_transfert',
                'date_transfert',
                'motif_transfert',
                'service_demandeur',
                'responsable_service',
                'type_usage',
                'justification',
                'type_correction',
                'responsable_correction',
                'date_constat',
                'commentaire_correction',
                'numero_facture',
                'date_facture',
                'mode_paiement'
            ]);
        });
    }
};
