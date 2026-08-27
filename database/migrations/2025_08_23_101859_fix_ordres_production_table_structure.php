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
        Schema::table('ordres_production', function (Blueprint $table) {
            // Ajouter les colonnes manquantes pour correspondre au modèle
            $table->renameColumn('numero', 'numero_ordre');
            $table->renameColumn('produit_id', 'article_produit_id');
            $table->renameColumn('quantite', 'quantite_a_produire');
            $table->renameColumn('date_debut', 'date_debut');
            $table->renameColumn('date_fin', 'date_fin_prevue');
            
            // Ajouter les colonnes manquantes
            $table->decimal('quantite_produite', 12, 2)->default(0)->after('quantite_a_produire');
            $table->text('description')->nullable()->after('observations');
            $table->decimal('cout_matieres', 15, 2)->default(0)->after('description');
            $table->decimal('cout_main_oeuvre', 15, 2)->default(0)->after('cout_matieres');
            $table->decimal('cout_total_estime', 15, 2)->default(0)->after('cout_main_oeuvre');
            $table->foreignId('responsable_id')->nullable()->constrained('users')->onDelete('set null')->after('cout_total_estime');
            
            // Ajouter softDeletes
            $table->softDeletes();
            
            // Ajouter des index pour les performances
            $table->index(['statut', 'priorite']);
            $table->index(['date_debut', 'date_fin_prevue']);
            $table->index('article_produit_id');
            $table->index('responsable_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ordres_production', function (Blueprint $table) {
            // Supprimer les index
            $table->dropIndex(['statut', 'priorite']);
            $table->dropIndex(['date_debut', 'date_fin_prevue']);
            $table->dropIndex(['article_produit_id']);
            $table->dropIndex(['responsable_id']);
            
            // Supprimer softDeletes
            $table->dropSoftDeletes();
            
            // Supprimer les colonnes ajoutées
            $table->dropForeign(['responsable_id']);
            $table->dropColumn([
                'quantite_produite',
                'description',
                'cout_matieres',
                'cout_main_oeuvre',
                'cout_total_estime',
                'responsable_id'
            ]);
            
            // Renommer les colonnes en arrière
            $table->renameColumn('numero_ordre', 'numero');
            $table->renameColumn('article_produit_id', 'produit_id');
            $table->renameColumn('quantite_a_produire', 'quantite');
            $table->renameColumn('date_fin_prevue', 'date_fin');
        });
    }
};
