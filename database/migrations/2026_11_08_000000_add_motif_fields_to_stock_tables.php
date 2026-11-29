<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute les champs nécessaires aux nouveaux motifs de sortie de stock
     * (retour fournisseur, échantillon, don, erreur de comptage, etc.).
     */
    public function up(): void
    {
        if (Schema::hasTable('sorties_stock')) {
            Schema::table('sorties_stock', function (Blueprint $table): void {
                if (! Schema::hasColumn('sorties_stock', 'entrepot_source')) {
                    $table->unsignedBigInteger('entrepot_source')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'type_approvisionnement')) {
                    $table->string('type_approvisionnement')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'responsable_approvisionnement')) {
                    $table->string('responsable_approvisionnement')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'date_approvisionnement')) {
                    $table->date('date_approvisionnement')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'justification_approvisionnement')) {
                    $table->text('justification_approvisionnement')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'fournisseur')) {
                    $table->string('fournisseur')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'numero_bon_retour')) {
                    $table->string('numero_bon_retour')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'motif_retour_fournisseur')) {
                    $table->string('motif_retour_fournisseur')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'etat_produit')) {
                    $table->string('etat_produit')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'beneficiaire')) {
                    $table->string('beneficiaire')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'stock_theorique')) {
                    $table->decimal('stock_theorique', 12, 2)->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'stock_physique')) {
                    $table->decimal('stock_physique', 12, 2)->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'responsable_comptage')) {
                    $table->string('responsable_comptage')->nullable();
                }

                if (! Schema::hasColumn('sorties_stock', 'date_comptage')) {
                    $table->date('date_comptage')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('sorties_stock')) {
            return;
        }

        $columns = [
            'entrepot_source',
            'type_approvisionnement',
            'responsable_approvisionnement',
            'date_approvisionnement',
            'justification_approvisionnement',
            'fournisseur',
            'numero_bon_retour',
            'motif_retour_fournisseur',
            'etat_produit',
            'beneficiaire',
            'stock_theorique',
            'stock_physique',
            'responsable_comptage',
            'date_comptage',
        ];

        $columnsToDrop = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn('sorties_stock', $column),
        ));

        if ($columnsToDrop === []) {
            return;
        }

        Schema::table('sorties_stock', function (Blueprint $table) use ($columnsToDrop): void {
            $table->dropColumn($columnsToDrop);
        });
    }
};
