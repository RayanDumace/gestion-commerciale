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
        if (!Schema::hasTable('ecriture_comptable_productions')) {
            return;
        }

        // Déterminer la colonne après laquelle ajouter type_production
        $afterColumn = 'type_ecriture';
        if (!Schema::hasColumn('ecriture_comptable_productions', 'type_ecriture')) {
            $afterColumn = 'ordre_production_m_p_id';
            if (!Schema::hasColumn('ecriture_comptable_productions', 'ordre_production_m_p_id')) {
                $afterColumn = null; // Ajouter à la fin si aucune colonne de référence n'existe
            }
        }

        Schema::table('ecriture_comptable_productions', function (Blueprint $table) use ($afterColumn) {
            if ($afterColumn) {
                $table->enum('type_production', ['mp', 'marchandise'])->default('mp')->after($afterColumn);
            } else {
                $table->enum('type_production', ['mp', 'marchandise'])->default('mp');
            }
        });

        // Ajouter l'index avec un nom court
        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            $table->index(['type_production', 'date_ecriture'], 'ecp_type_prod_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('ecriture_comptable_productions')) {
            return;
        }

        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            // Supprimer l'index si la colonne existe
            if (Schema::hasColumn('ecriture_comptable_productions', 'type_production')) {
                try {
                    $table->dropIndex('ecp_type_prod_date_idx');
                } catch (\Exception $e) {
                    // L'index n'existe peut-être pas
                }
                $table->dropColumn('type_production');
            }
        });
    }
};
