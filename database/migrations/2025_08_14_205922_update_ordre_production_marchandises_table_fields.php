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
        Schema::table('ordre_production_marchandises', function (Blueprint $table) {
            // Renommer les colonnes
            $table->renameColumn('quantite_prevue', 'quantite_a_produire');
            $table->renameColumn('date_debut_prevue', 'date_debut');
            $table->renameColumn('notes', 'instructions');

            // Ajouter la colonne observations
            $table->text('observations')->nullable()->after('instructions');

            // Mettre à jour l'enum statut
            $table->enum('statut', ['en_attente', 'en_cours', 'termine', 'annule'])->default('en_attente')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ordre_production_marchandises', function (Blueprint $table) {
            // Renommer les colonnes en arrière
            $table->renameColumn('quantite_a_produire', 'quantite_prevue');
            $table->renameColumn('date_debut', 'date_debut_prevue');
            $table->renameColumn('instructions', 'notes');

            // Supprimer la colonne observations
            $table->dropColumn('observations');

            // Remettre l'enum statut original
            $table->enum('statut', ['planifie', 'en_cours', 'termine', 'annule', 'en_pause'])->default('planifie')->change();
        });
    }
};
