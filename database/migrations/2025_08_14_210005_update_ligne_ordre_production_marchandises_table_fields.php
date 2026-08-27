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
        Schema::table('ligne_ordre_production_marchandises', function (Blueprint $table) {
            // Renommer les colonnes
            $table->renameColumn('quantite_prevue', 'quantite_requise');
            $table->renameColumn('quantite_reelle', 'quantite_consommee');

            // Ajouter la colonne unite
            $table->string('unite')->nullable()->after('quantite_consommee');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ligne_ordre_production_marchandises', function (Blueprint $table) {
            // Renommer les colonnes en arrière
            $table->renameColumn('quantite_requise', 'quantite_prevue');
            $table->renameColumn('quantite_consommee', 'quantite_reelle');

            // Supprimer la colonne unite
            $table->dropColumn('unite');
        });
    }
};
