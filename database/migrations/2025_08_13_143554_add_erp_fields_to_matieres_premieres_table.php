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
        Schema::table('matieres_premieres', function (Blueprint $table) {
            // Champs existants à renommer/modifier
            $table->renameColumn('stock_min', 'seuil_alerte');
            $table->renameColumn('prix_unitaire', 'prix_achat_moyen');
            
            // Nouveaux champs ERP
            $table->decimal('stock_actuel', 12, 2)->default(0)->after('seuil_alerte');
            $table->decimal('valeur_stock', 12, 2)->default(0)->after('stock_actuel');
            $table->decimal('prix_vente', 12, 2)->default(0)->after('prix_achat_moyen');
            $table->decimal('taux_tva', 5, 2)->default(0)->after('prix_vente');
            
            // Informations fournisseur
            $table->string('fournisseur_principal')->nullable()->after('taux_tva');
            $table->string('code_fournisseur')->nullable()->after('fournisseur_principal');
            $table->integer('delai_livraison')->default(7)->after('code_fournisseur');
            
            // Stockage et emplacement
            $table->string('emplacement')->nullable()->after('delai_livraison');
            $table->enum('conditions_stockage', ['refrigere', 'congele', 'sec', 'humide', 'ventile', 'obscurite'])->nullable()->after('emplacement');
            
            // Comptabilité
            $table->string('compte_comptable')->nullable()->after('conditions_stockage');
            $table->foreignId('responsable_id')->nullable()->constrained('users')->onDelete('set null')->after('compte_comptable');
            
            // Informations analytiques
            $table->integer('rotation_stocks')->default(12)->after('responsable_id'); // en mois
            $table->decimal('consommation_mensuelle', 12, 2)->default(0)->after('rotation_stocks');
            $table->decimal('cout_possession', 5, 2)->default(25)->after('consommation_mensuelle'); // en pourcentage
            $table->enum('niveau_criticite', ['faible', 'moyen', 'eleve', 'critique'])->default('moyen')->after('cout_possession');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('matieres_premieres', function (Blueprint $table) {
            // Supprimer les nouveaux champs
            $table->dropForeign(['responsable_id']);
            $table->dropColumn([
                'stock_actuel',
                'valeur_stock',
                'prix_vente',
                'taux_tva',
                'fournisseur_principal',
                'code_fournisseur',
                'delai_livraison',
                'emplacement',
                'conditions_stockage',
                'compte_comptable',
                'responsable_id',
                'rotation_stocks',
                'consommation_mensuelle',
                'cout_possession',
                'niveau_criticite'
            ]);
            
            // Restaurer les noms originaux
            $table->renameColumn('seuil_alerte', 'stock_min');
            $table->renameColumn('prix_achat_moyen', 'prix_unitaire');
        });
    }
};
