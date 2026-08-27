<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite ne supporte pas la modification d'ENUM
        // Pour SQLite, on peut ignorer car il ne force pas les contraintes ENUM
        if (DB::getDriverName() !== 'sqlite') {
            // Modifier l'ENUM pour inclure 'rejete'
            DB::statement("ALTER TABLE mouvements_caisse 
                MODIFY COLUMN statut 
                ENUM('en_attente', 'valide', 'annule', 'rejete') 
                DEFAULT 'valide'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // SQLite ne supporte pas MODIFY COLUMN
        if (DB::getDriverName() !== 'sqlite') {
            // Restaurer l'ENUM original sans 'rejete'
            // Note: Les mouvements avec statut 'rejete' devront être mis à jour avant le rollback
            DB::statement("UPDATE mouvements_caisse SET statut = 'annule' WHERE statut = 'rejete'");
            
            DB::statement("ALTER TABLE mouvements_caisse 
                MODIFY COLUMN statut 
                ENUM('en_attente', 'valide', 'annule') 
                DEFAULT 'valide'");
        }
    }
};
