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
        // Pour SQLite, nous devons recréer la table car ALTER COLUMN n'est pas supporté
        if (config('database.default') === 'sqlite') {
            $this->recreateTableForSQLite();
        } else {
            // Pour MySQL/PostgreSQL, utiliser ALTER TABLE
            Schema::table('categorie_articles', function (Blueprint $table) {
                $table->string('libelle')->nullable()->change();
                $table->string('conditionnement')->nullable()->change();
                $table->string('compte_comptable')->nullable()->change();
                $table->float('taux_tva')->nullable()->change();
            });
        }
    }

    /**
     * Recreate table for SQLite compatibility
     */
    private function recreateTableForSQLite(): void
    {
        // Désactiver les clés étrangères temporairement
        DB::statement('PRAGMA foreign_keys = OFF');

        // Créer une table temporaire avec les nouvelles contraintes
        DB::statement('
            CREATE TABLE categorie_articles_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                code VARCHAR NOT NULL UNIQUE,
                libelle VARCHAR,
                description TEXT,
                categorie_parente_id INTEGER,
                conditionnement VARCHAR,
                compte_comptable VARCHAR,
                taux_tva REAL,
                actif BOOLEAN DEFAULT 1 NOT NULL,
                type_element VARCHAR,
                categorie_mp_id INTEGER,
                categorie_marchandise_id INTEGER,
                source_sync VARCHAR,
                last_sync_at DATETIME,
                responsable_id INTEGER,
                seuil_alerte NUMERIC,
                stock_maximum NUMERIC,
                conditions_stockage VARCHAR,
                duree_conservation INTEGER,
                tags TEXT,
                notes_internes TEXT,
                synchronisation_erp BOOLEAN,
                niveau_hierarchique INTEGER,
                type_produit VARCHAR,
                niveau_criticite VARCHAR,
                delai_production_jours INTEGER,
                cout_production_standard NUMERIC,
                marge_beneficiaire NUMERIC,
                created_at DATETIME,
                updated_at DATETIME
            )
        ');

        // Copier les données existantes
        DB::statement('
            INSERT INTO categorie_articles_new 
            SELECT * FROM categorie_articles
        ');

        // Supprimer l'ancienne table
        DB::statement('DROP TABLE categorie_articles');

        // Renommer la nouvelle table
        DB::statement('ALTER TABLE categorie_articles_new RENAME TO categorie_articles');

        // Réactiver les clés étrangères
        DB::statement('PRAGMA foreign_keys = ON');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pour SQLite, difficile de faire marche arrière
        if (config('database.default') !== 'sqlite') {
            Schema::table('categorie_articles', function (Blueprint $table) {
                $table->string('libelle')->nullable(false)->change();
                $table->string('conditionnement')->nullable(false)->change();
                $table->string('compte_comptable')->nullable(false)->change();
                $table->float('taux_tva')->nullable(false)->change();
            });
        }
    }
};