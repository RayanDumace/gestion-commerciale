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
        Schema::table('clients', function (Blueprint $table) {
            // Supprimer l'ancien champ echeance s'il existe
            if (Schema::hasColumn('clients', 'echeance')) {
                $table->dropColumn('echeance');
            }
            
            // Ajouter le champ delai_echeance s'il n'existe pas
            if (!Schema::hasColumn('clients', 'delai_echeance')) {
                $table->integer('delai_echeance')->default(30)->after('solde');
            }
            
            // S'assurer que le champ NUI est en minuscules pour la cohérence
            if (Schema::hasColumn('clients', 'NUI')) {
                $table->renameColumn('NUI', 'nui');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Restaurer l'ancien champ echeance
            if (Schema::hasColumn('clients', 'delai_echeance')) {
                $table->dropColumn('delai_echeance');
            }
            
            if (!Schema::hasColumn('clients', 'echeance')) {
                $table->date('echeance')->nullable()->after('solde');
            }
            
            // Restaurer le nom original du champ NUI
            if (Schema::hasColumn('clients', 'nui')) {
                $table->renameColumn('nui', 'NUI');
            }
        });
    }
};
