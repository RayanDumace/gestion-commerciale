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
            Schema::table('articles', function (Blueprint $table) {
                $table->decimal('prix_grossiste', 12, 2)->nullable()->change();
                $table->decimal('prix_detailant', 12, 2)->nullable()->change();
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

        // Obtenir la structure de la table existante
        $columns = DB::select("PRAGMA table_info(articles)");

        // Créer la nouvelle table avec les modifications
        $createTable = "CREATE TABLE articles_new (";
        $columnDefs = [];

        foreach ($columns as $column) {
            $name = $column->name;
            $type = $column->type;
            $notnull = $column->notnull;
            $default = $column->dflt_value;
            $pk = $column->pk;

            $columnDef = "$name $type";

            // Modifications pour les champs de prix
            if ($name === 'prix_grossiste' || $name === 'prix_detailant') {
                $notnull = 0; // Rendre nullable
            }

            if ($notnull && !$pk) {
                $columnDef .= " NOT NULL";
            }

            if ($default !== null && !$pk) {
                $columnDef .= " DEFAULT " . ($default === '' ? "''" : $default);
            }

            if ($pk) {
                $columnDef .= " PRIMARY KEY AUTOINCREMENT";
            }

            $columnDefs[] = $columnDef;
        }

        $createTable .= implode(', ', $columnDefs) . ")";

        DB::statement($createTable);

        // Copier les données existantes en spécifiant les colonnes
        $columnNames = array_map(function($col) { return $col->name; }, $columns);
        $columnList = implode(', ', $columnNames);

        DB::statement("INSERT INTO articles_new ($columnList) SELECT $columnList FROM articles");

        // Supprimer l'ancienne table
        DB::statement('DROP TABLE articles');

        // Renommer la nouvelle table
        DB::statement('ALTER TABLE articles_new RENAME TO articles');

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
            Schema::table('articles', function (Blueprint $table) {
                $table->decimal('prix_grossiste', 12, 2)->nullable(false)->change();
                $table->decimal('prix_detailant', 12, 2)->nullable(false)->change();
            });
        }
    }
};
