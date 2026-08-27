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
        // Pour SQLite, utiliser des requêtes SQL directes pour éviter les problèmes avec les index automatiques
        if (config('database.default') === 'sqlite' || config('database.connections.'.config('database.default').'.driver') === 'sqlite') {
            $this->addColumnsForSQLite();
        } else {
            Schema::table('categorie_articles', function (Blueprint $table) {
                if (!Schema::hasColumn('categorie_articles', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable()->after('synchronisation_erp');
                    $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                }
                
                if (!Schema::hasColumn('categorie_articles', 'updated_by')) {
                    $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
                    $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
                }
            });
        }
    }

    /**
     * Ajouter les colonnes pour SQLite en utilisant des requêtes SQL directes
     */
    private function addColumnsForSQLite(): void
    {
        // Vérifier si les colonnes existent déjà
        $columns = DB::select("PRAGMA table_info(categorie_articles)");
        $columnNames = array_column($columns, 'name');
        
        if (!in_array('created_by', $columnNames)) {
            DB::statement('ALTER TABLE categorie_articles ADD COLUMN created_by INTEGER NULL');
        }
        
        if (!in_array('updated_by', $columnNames)) {
            DB::statement('ALTER TABLE categorie_articles ADD COLUMN updated_by INTEGER NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pour SQLite, utiliser des requêtes SQL directes
        if (config('database.default') === 'sqlite' || config('database.connections.'.config('database.default').'.driver') === 'sqlite') {
            $columns = DB::select("PRAGMA table_info(categorie_articles)");
            $columnNames = array_column($columns, 'name');
            
            if (in_array('updated_by', $columnNames)) {
                // SQLite ne supporte pas DROP COLUMN directement, donc on ne peut pas vraiment faire le rollback
                // On laisse la colonne en place
            }
            
            if (in_array('created_by', $columnNames)) {
                // SQLite ne supporte pas DROP COLUMN directement, donc on ne peut pas vraiment faire le rollback
                // On laisse la colonne en place
            }
        } else {
            Schema::table('categorie_articles', function (Blueprint $table) {
                if (Schema::hasColumn('categorie_articles', 'updated_by')) {
                    $table->dropForeign(['updated_by']);
                    $table->dropColumn('updated_by');
                }
                
                if (Schema::hasColumn('categorie_articles', 'created_by')) {
                    $table->dropForeign(['created_by']);
                    $table->dropColumn('created_by');
                }
            });
        }
    }
};
