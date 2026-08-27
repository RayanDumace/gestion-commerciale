<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bordereaux_livraison')) {
            return;
        }

        // Ajouter la colonne seulement si elle n'existe pas
        if (!Schema::hasColumn('bordereaux_livraison', 'facture_vente_direct_id')) {
            Schema::table('bordereaux_livraison', function (Blueprint $table) {
                $table->foreignId('facture_vente_direct_id')->nullable()->after('facture_normale_id')->constrained('facture_vente_directs')->onDelete('set null');
            });
        } else {
            // Si la colonne existe déjà, vérifier si la contrainte de clé étrangère existe
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'bordereaux_livraison' 
                AND COLUMN_NAME = 'facture_vente_direct_id' 
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            
            if (empty($foreignKeys)) {
                // Ajouter seulement la contrainte de clé étrangère
                Schema::table('bordereaux_livraison', function (Blueprint $table) {
                    $table->foreign('facture_vente_direct_id')->references('id')->on('facture_vente_directs')->onDelete('set null');
                });
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('bordereaux_livraison')) {
            return;
        }

        // Supprimer la colonne seulement si elle existe
        if (Schema::hasColumn('bordereaux_livraison', 'facture_vente_direct_id')) {
            Schema::table('bordereaux_livraison', function (Blueprint $table) {
                $table->dropForeign(['facture_vente_direct_id']);
                $table->dropColumn('facture_vente_direct_id');
            });
        }
    }
};
