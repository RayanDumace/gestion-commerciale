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
        // Pour SQLite, la colonne est déjà en TEXT, pas besoin de modification
        // SQLite ne supporte pas les ENUM, donc il stocke déjà les valeurs comme texte
        // On s'assure juste que les valeurs existantes sont valides

        if (DB::connection()->getDriverName() === 'sqlite') {
            // Vérifier et nettoyer les valeurs si nécessaire
            DB::statement("UPDATE bordereaux_livraison SET statut = 'en_attente' WHERE statut NOT IN ('brouillon', 'en_attente', 'valide', 'livre', 'annule')");
        } else {
            // Pour MySQL/PostgreSQL - changer ENUM en VARCHAR
            DB::statement("ALTER TABLE bordereaux_livraison MODIFY COLUMN statut VARCHAR(50) DEFAULT 'brouillon'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rollback : remettre les valeurs par défaut
        if (DB::connection()->getDriverName() === 'sqlite') {
            // Pour SQLite, remettre brouillon en en_attente
            DB::statement("UPDATE bordereaux_livraison SET statut = 'en_attente' WHERE statut = 'brouillon'");
        } else {
            // Pour MySQL/PostgreSQL - remettre l'ENUM
            DB::statement("ALTER TABLE bordereaux_livraison MODIFY COLUMN statut ENUM('en_attente', 'valide', 'livre', 'annule') DEFAULT 'en_attente'");
        }
    }
};

