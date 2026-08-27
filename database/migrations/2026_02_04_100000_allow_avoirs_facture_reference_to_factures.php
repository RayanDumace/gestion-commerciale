<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permet à la colonne facture_reference de la table avoirs de référencer
     * soit facture_vente_directs.id soit factures.id (factures converties).
     */
    public function up(): void
    {
        // Vérifier si la clé étrangère existe avant de la supprimer
        $driver = DB::getDriverName();
        
        if ($driver === 'mysql') {
            // Pour MySQL, vérifier si la contrainte existe
            try {
                $constraint = DB::selectOne(
                    "SELECT CONSTRAINT_NAME 
                     FROM information_schema.KEY_COLUMN_USAGE 
                     WHERE TABLE_SCHEMA = DATABASE() 
                     AND TABLE_NAME = 'avoirs' 
                     AND COLUMN_NAME = 'facture_reference' 
                     AND CONSTRAINT_NAME != 'PRIMARY'
                     LIMIT 1"
                );
                
                if ($constraint && isset($constraint->CONSTRAINT_NAME)) {
                    $constraintName = $constraint->CONSTRAINT_NAME;
                    try {
                        Schema::table('avoirs', function (Blueprint $table) use ($constraintName) {
                            $table->dropForeign($constraintName);
                        });
                    } catch (\Exception $e) {
                        // Essayer avec le nom standard
                        try {
                            Schema::table('avoirs', function (Blueprint $table) {
                                $table->dropForeign(['facture_reference']);
                            });
                        } catch (\Exception $e2) {
                            // La clé étrangère n'existe pas ou a déjà été supprimée
                        }
                    }
                }
            } catch (\Exception $e) {
                // Si la requête échoue, essayer directement avec try-catch
                try {
                    Schema::table('avoirs', function (Blueprint $table) {
                        $table->dropForeign(['facture_reference']);
                    });
                } catch (\Exception $e2) {
                    // La clé étrangère n'existe pas, ce n'est pas grave
                }
            }
        } else {
            // Pour les autres bases de données, utiliser try-catch
            try {
                Schema::table('avoirs', function (Blueprint $table) {
                    $table->dropForeign(['facture_reference']);
                });
            } catch (\Exception $e) {
                // La clé étrangère n'existe peut-être pas
                try {
                    Schema::table('avoirs', function (Blueprint $table) {
                        $table->dropForeign('avoirs_facture_reference_foreign');
                    });
                } catch (\Exception $e2) {
                    // La clé étrangère n'existe pas, ce n'est pas grave
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Vérifier si la colonne existe avant de recréer la clé étrangère
        if (Schema::hasColumn('avoirs', 'facture_reference')) {
            // Vérifier si la clé étrangère n'existe pas déjà
            $driver = DB::getDriverName();
            $constraintExists = false;
            
            if ($driver === 'mysql') {
                $constraint = DB::selectOne(
                    "SELECT CONSTRAINT_NAME 
                     FROM information_schema.KEY_COLUMN_USAGE 
                     WHERE TABLE_SCHEMA = DATABASE() 
                     AND TABLE_NAME = 'avoirs' 
                     AND COLUMN_NAME = 'facture_reference' 
                     AND CONSTRAINT_NAME != 'PRIMARY'"
                );
                $constraintExists = $constraint !== null;
            }
            
            if (!$constraintExists) {
                Schema::table('avoirs', function (Blueprint $table) {
                    $table->foreign('facture_reference')
                        ->references('id')
                        ->on('facture_vente_directs')
                        ->onDelete('cascade');
                });
            }
        }
    }
};
