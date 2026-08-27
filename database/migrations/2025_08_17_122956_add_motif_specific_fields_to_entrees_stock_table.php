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
        if (!Schema::hasTable('entrees_stock')) {
            return;
        }

        Schema::table('entrees_stock', function (Blueprint $table) {
            // Champs spécifiques pour Achat Fournisseur
            if (!Schema::hasColumn('entrees_stock', 'fournisseur')) {
                $table->string('fournisseur', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'numero_facture_fournisseur')) {
                $table->string('numero_facture_fournisseur', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'date_facture_fournisseur')) {
                $table->date('date_facture_fournisseur')->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'conditions_paiement')) {
                $table->string('conditions_paiement', 191)->nullable();
            }
            
            // Champs spécifiques pour Retour Client
            if (!Schema::hasColumn('entrees_stock', 'client')) {
                $table->string('client', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'numero_facture_client')) {
                $table->string('numero_facture_client', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'date_facture_client')) {
                $table->date('date_facture_client')->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'motif_retour')) {
                $table->text('motif_retour')->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'etat_produit')) {
                $table->string('etat_produit', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'remise_stock_possible')) {
                $table->string('remise_stock_possible', 191)->nullable();
            }
            
            // Champs spécifiques pour Correction d'Inventaire
            if (!Schema::hasColumn('entrees_stock', 'type_correction')) {
                $table->string('type_correction', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'stock_theorique')) {
                $table->decimal('stock_theorique', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'stock_physique')) {
                $table->decimal('stock_physique', 10, 2)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'responsable_inventaire')) {
                $table->string('responsable_inventaire', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'date_inventaire')) {
                $table->date('date_inventaire')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('entrees_stock')) {
            return;
        }

        // Supprimer les colonnes seulement si elles existent
        $columnsToDrop = [];
        $columns = [
            'fournisseur',
            'numero_facture_fournisseur',
            'date_facture_fournisseur',
            'conditions_paiement',
            'client',
            'numero_facture_client',
            'date_facture_client',
            'motif_retour',
            'etat_produit',
            'remise_stock_possible',
            'type_correction',
            'stock_theorique',
            'stock_physique',
            'responsable_inventaire',
            'date_inventaire'
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('entrees_stock', $column)) {
                $columnsToDrop[] = $column;
            }
        }

        if (!empty($columnsToDrop)) {
            Schema::table('entrees_stock', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
