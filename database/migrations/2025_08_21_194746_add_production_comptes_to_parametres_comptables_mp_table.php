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
        Schema::table('parametres_comptables_mp', function (Blueprint $table) {
            // Supprimer les comptes non liés à la production
            $table->dropColumn([
                'fournisseurs_mp',
                'frais_achat_mp',
                'rrr_achats_mp',
                'variation_stock_mp',
                'depreciation_stock_mp',
                'provision_stock_mp',
                'tva_deductible_mp',
                'tva_collectee',
                'charges_exceptionnelles',
                'charges_financieres',
                'banque_principale',
                'caisse',
                'effets_payer',
                'effets_recevoir'
            ]);

            // Ajouter les comptes de production
            $table->string('compte_salaires', 20)->nullable()->comment('Main d\'œuvre directe');
            $table->string('charges_indirectes', 20)->nullable()->comment('Charges indirectes de production');
            $table->string('compte_amortissements', 20)->nullable()->comment('Amortissements machines');
            $table->string('compte_energie', 20)->nullable()->comment('Énergie et utilités');
            $table->string('compte_entretien', 20)->nullable()->comment('Entretien et réparations');
            $table->string('compte_emballages', 20)->nullable()->comment('Emballages et conditionnement');
            $table->string('compte_qualite', 20)->nullable()->comment('Contrôle qualité');
            $table->string('compte_transport_prod', 20)->nullable()->comment('Transport de production');
            $table->string('compte_stock_encours', 20)->nullable()->comment('Stock en cours de production');
            $table->string('compte_dechets', 20)->nullable()->comment('Déchets et rebuts');
            $table->string('compte_rendement', 20)->nullable()->comment('Rendements et pertes');

            // Comptes pour articles produits
            $table->string('stock_articles_finis', 20)->nullable()->comment('Stock articles finis');
            $table->string('cout_articles_finis', 20)->nullable()->comment('Coût articles finis');
            $table->string('vente_articles_finis', 20)->nullable()->comment('Vente articles finis');

            // Comptes pour matières premières produites
            $table->string('stock_mp_produites', 20)->nullable()->comment('Stock MP produites');
            $table->string('cout_mp_produites', 20)->nullable()->comment('Coût MP produites');
            $table->string('vente_mp_produites', 20)->nullable()->comment('Vente MP produites');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parametres_comptables_mp', function (Blueprint $table) {
            // Restaurer les comptes supprimés
            $table->string('fournisseurs_mp', 20)->nullable();
            $table->string('frais_achat_mp', 20)->nullable();
            $table->string('rrr_achats_mp', 20)->nullable();
            $table->string('variation_stock_mp', 20)->nullable();
            $table->string('depreciation_stock_mp', 20)->nullable();
            $table->string('provision_stock_mp', 20)->nullable();
            $table->string('tva_deductible_mp', 20)->nullable();
            $table->string('tva_collectee', 20)->nullable();
            $table->string('charges_exceptionnelles', 20)->nullable();
            $table->string('charges_financieres', 20)->nullable();
            $table->string('banque_principale', 20)->nullable();
            $table->string('caisse', 20)->nullable();
            $table->string('effets_payer', 20)->nullable();
            $table->string('effets_recevoir', 20)->nullable();

            // Supprimer les comptes de production ajoutés
            $table->dropColumn([
                'compte_salaires',
                'charges_indirectes',
                'compte_amortissements',
                'compte_energie',
                'compte_entretien',
                'compte_emballages',
                'compte_qualite',
                'compte_transport_prod',
                'compte_stock_encours',
                'compte_dechets',
                'compte_rendement',
                'stock_articles_finis',
                'cout_articles_finis',
                'vente_articles_finis',
                'stock_mp_produites',
                'cout_mp_produites',
                'vente_mp_produites'
            ]);
        });
    }
};
