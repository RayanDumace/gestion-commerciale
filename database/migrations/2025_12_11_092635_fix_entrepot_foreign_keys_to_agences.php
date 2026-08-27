<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Cette migration supprime les contraintes de clés étrangères incorrectes qui référencent 'entrepots'
     * Les contraintes correctes seront recréées lors d'une prochaine modification de ces tables
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        // Pour SQLite, il est très difficile de modifier les contraintes de clés étrangères
        // La solution est dans clearExistingData() qui désactive temporairement les contraintes
        // Pour les autres bases de données, on peut essayer de supprimer les contraintes incorrectes
        
        if ($driver !== 'sqlite') {
            // Corriger stock_production
            if (Schema::hasTable('stock_production')) {
                Schema::table('stock_production', function (Blueprint $table) {
                    try {
                        // Essayer de supprimer la contrainte (peut avoir différents noms selon la DB)
                        $table->dropForeign(['entrepot_id']);
                    } catch (\Exception $e) {
                        // Contrainte peut ne pas exister ou avoir un nom différent
                    }
                });
            }

            // Corriger mouvements_stock_production
            if (Schema::hasTable('mouvements_stock_production')) {
                Schema::table('mouvements_stock_production', function (Blueprint $table) {
                    try {
                        $table->dropForeign(['entrepot_id']);
                    } catch (\Exception $e) {
                        // Contrainte peut ne pas exister
                    }
                });
            }

            // Corriger productions (si la colonne existe toujours)
            if (Schema::hasTable('productions') && Schema::hasColumn('productions', 'entrepot_id')) {
                Schema::table('productions', function (Blueprint $table) {
                    try {
                        $table->dropForeign(['entrepot_id']);
                    } catch (\Exception $e) {
                        // Contrainte peut ne pas exister
                    }
                });
            }
        }
        
        // Note: Pour SQLite, la solution de contournement dans ImportController::clearExistingData()
        // désactive temporairement les contraintes de clés étrangères lors de la suppression des articles.
        // Les migrations corrigées utiliseront désormais 'agences' au lieu de 'entrepots'.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Ne pas inverser cette migration car elle corrige une erreur
        // Les contraintes doivent rester sur 'agences' et non 'entrepots'
    }
};
