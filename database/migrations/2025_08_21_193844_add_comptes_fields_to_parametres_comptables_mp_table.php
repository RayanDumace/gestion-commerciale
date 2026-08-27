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
            // Achats et Approvisionnements
            $table->string('achats_mp', 20)->nullable();
            $table->string('fournisseurs_mp', 20)->nullable();
            $table->string('frais_achat_mp', 20)->nullable();
            $table->string('rrr_achats_mp', 20)->nullable();
            
            // Stock et Valorisation
            $table->string('stock_mp', 20)->nullable();
            $table->string('variation_stock_mp', 20)->nullable();
            $table->string('depreciation_stock_mp', 20)->nullable();
            $table->string('provision_stock_mp', 20)->nullable();
            
            // Consommation et Production
            $table->string('consommation_mp', 20)->nullable();
            $table->string('production_cours', 20)->nullable();
            $table->string('produits_finis', 20)->nullable();
            $table->string('cout_production', 20)->nullable();
            
            // Taxes et Charges
            $table->string('tva_deductible_mp', 20)->nullable();
            $table->string('tva_collectee', 20)->nullable();
            $table->string('charges_exceptionnelles', 20)->nullable();
            $table->string('charges_financieres', 20)->nullable();
            
            // Trésorerie et Banque
            $table->string('banque_principale', 20)->nullable();
            $table->string('caisse', 20)->nullable();
            $table->string('effets_payer', 20)->nullable();
            $table->string('effets_recevoir', 20)->nullable();
            
            // Paramètres Généraux
            $table->enum('methode_valorisation', ['fifo', 'lifo', 'cmup', 'standard'])->default('cmup');
            $table->integer('seuil_alerte_jours')->default(30);
            $table->decimal('taux_tva_defaut', 5, 2)->default(18.00);
            $table->string('devise_principale', 3)->default('XAF');
            
            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            
            // Index
            $table->index('created_by');
            $table->index('updated_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parametres_comptables_mp', function (Blueprint $table) {
            $table->dropColumn([
                'achats_mp', 'fournisseurs_mp', 'frais_achat_mp', 'rrr_achats_mp',
                'stock_mp', 'variation_stock_mp', 'depreciation_stock_mp', 'provision_stock_mp',
                'consommation_mp', 'production_cours', 'produits_finis', 'cout_production',
                'tva_deductible_mp', 'tva_collectee', 'charges_exceptionnelles', 'charges_financieres',
                'banque_principale', 'caisse', 'effets_payer', 'effets_recevoir',
                'methode_valorisation', 'seuil_alerte_jours', 'taux_tva_defaut', 'devise_principale',
                'created_by', 'updated_by'
            ]);
        });
    }
};
