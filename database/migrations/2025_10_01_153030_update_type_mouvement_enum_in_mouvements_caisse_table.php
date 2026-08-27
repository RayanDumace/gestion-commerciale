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
        // Pour SQLite, on doit recréer la table avec les nouvelles valeurs enum
        // Mais pour simplifier, on va juste changer le type de colonne en string
        // car les vérifications seront faites au niveau du FormRequest

        if (DB::getDriverName() === 'sqlite') {
            // SQLite ne supporte pas la modification directe d'enum
            // Les validations seront gérées par les FormRequests
        } else {
            // Pour MySQL/PostgreSQL
            DB::statement("ALTER TABLE mouvements_caisse MODIFY COLUMN type_mouvement ENUM('entree', 'sortie', 'transfert', 'avance', 'encaissement', 'decaissement') DEFAULT 'entree'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE mouvements_caisse MODIFY COLUMN type_mouvement ENUM('entree', 'sortie', 'transfert') DEFAULT 'entree'");
        }
    }
};
