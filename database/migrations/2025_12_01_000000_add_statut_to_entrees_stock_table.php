<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('entrees_stock')) {
            return;
        }

        // Ajouter chaque colonne seulement si elle n'existe pas
        if (!Schema::hasColumn('entrees_stock', 'statut')) {
            Schema::table('entrees_stock', function (Blueprint $table) {
                $table->enum('statut', ['en_attente', 'validee', 'rejetee'])->default('en_attente')->after('commentaire');
            });
        }
        
        if (!Schema::hasColumn('entrees_stock', 'valide_par')) {
            Schema::table('entrees_stock', function (Blueprint $table) {
                $table->foreignId('valide_par')->nullable()->constrained('users')->onDelete('set null')->after('statut');
            });
        } else {
            // Vérifier si la contrainte de clé étrangère existe
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'entrees_stock' 
                AND COLUMN_NAME = 'valide_par' 
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            
            if (empty($foreignKeys)) {
                Schema::table('entrees_stock', function (Blueprint $table) {
                    $table->foreign('valide_par')->references('id')->on('users')->onDelete('set null');
                });
            }
        }
        
        if (!Schema::hasColumn('entrees_stock', 'date_validation')) {
            Schema::table('entrees_stock', function (Blueprint $table) {
                $table->timestamp('date_validation')->nullable()->after('valide_par');
            });
        }
        
        if (!Schema::hasColumn('entrees_stock', 'motif_rejet')) {
            Schema::table('entrees_stock', function (Blueprint $table) {
                $table->text('motif_rejet')->nullable()->after('date_validation');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('entrees_stock')) {
            return;
        }

        $columnsToDrop = [];
        
        if (Schema::hasColumn('entrees_stock', 'valide_par')) {
            try {
                Schema::table('entrees_stock', function (Blueprint $table) {
                    $table->dropForeign(['valide_par']);
                });
            } catch (\Exception $e) {
                // La contrainte n'existe peut-être pas, on continue
            }
            $columnsToDrop[] = 'valide_par';
        }
        
        if (Schema::hasColumn('entrees_stock', 'statut')) {
            $columnsToDrop[] = 'statut';
        }
        
        if (Schema::hasColumn('entrees_stock', 'date_validation')) {
            $columnsToDrop[] = 'date_validation';
        }
        
        if (Schema::hasColumn('entrees_stock', 'motif_rejet')) {
            $columnsToDrop[] = 'motif_rejet';
        }
        
        if (!empty($columnsToDrop)) {
            Schema::table('entrees_stock', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
