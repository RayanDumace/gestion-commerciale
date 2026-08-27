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
        // SQLite ne supporte pas MODIFY COLUMN
        // SQLite ne force pas les contraintes ENUM, donc on peut ignorer la modification
        if (DB::getDriverName() !== 'sqlite') {
            // Modifier l'ENUM pour inclure tous les statuts utilisés
            DB::statement("ALTER TABLE facture_vente_directs MODIFY COLUMN statut ENUM('brouillon', 'en_attente', 'validee', 'annulee') DEFAULT 'brouillon'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // SQLite ne supporte pas MODIFY COLUMN
        if (DB::getDriverName() !== 'sqlite') {
            // Restaurer l'ENUM original (sans en_attente)
            DB::statement("ALTER TABLE facture_vente_directs MODIFY COLUMN statut ENUM('brouillon', 'validee', 'annulee') DEFAULT 'brouillon'");
        }
    }
};
