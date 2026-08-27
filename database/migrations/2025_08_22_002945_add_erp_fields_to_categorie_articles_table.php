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
        Schema::table('categorie_articles', function (Blueprint $table) {
            // Renommer categorie_parent_id en categorie_parente_id si nécessaire
            if (Schema::hasColumn('categorie_articles', 'categorie_parent_id')) {
                $table->renameColumn('categorie_parent_id', 'categorie_parente_id');
            }

            // Nouveaux champs ERP
            if (!Schema::hasColumn('categorie_articles', 'niveau_hierarchique')) {
                $table->integer('niveau_hierarchique')->default(1)->after('responsable_id');
            }

            if (!Schema::hasColumn('categorie_articles', 'stock_maximum')) {
                $table->decimal('stock_maximum', 10, 3)->default(0)->after('seuil_alerte');
            }

            if (!Schema::hasColumn('categorie_articles', 'duree_conservation')) {
                $table->integer('duree_conservation')->default(0)->after('conditions_stockage');
            }

            if (!Schema::hasColumn('categorie_articles', 'synchronisation_erp')) {
                $table->boolean('synchronisation_erp')->default(false)->after('notes_internes');
            }

            // Ajouter des index pour améliorer les performances
            $table->index(['categorie_parente_id', 'actif']);
            $table->index(['responsable_id', 'actif']);
            $table->index(['type_element', 'actif']);
            $table->index(['synchronisation_erp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorie_articles', function (Blueprint $table) {
            // Supprimer les index
            $table->dropIndex(['categorie_parente_id', 'actif']);
            $table->dropIndex(['responsable_id', 'actif']);
            $table->dropIndex(['type_element', 'actif']);
            $table->dropIndex(['synchronisation_erp']);

            // Supprimer les nouveaux champs
            $table->dropColumn([
                'niveau_hierarchique',
                'stock_maximum',
                'duree_conservation',
                'synchronisation_erp'
            ]);

            // Renommer categorie_parente_id en categorie_parent_id si nécessaire
            if (Schema::hasColumn('categorie_articles', 'categorie_parente_id')) {
                $table->renameColumn('categorie_parente_id', 'categorie_parent_id');
            }
        });
    }
};
