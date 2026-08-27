<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Ajoute les contraintes de clés étrangères pour les champs de traçabilité des proformas
     */
    public function up(): void
    {
        if (!Schema::hasTable('proformas')) {
            return;
        }

        // Vérifier si les colonnes existent avant d'ajouter les contraintes
        $columnsToAddFK = [];
        if (Schema::hasColumn('proformas', 'confirme_par')) {
            $columnsToAddFK[] = 'confirme_par';
        }
        if (Schema::hasColumn('proformas', 'valide_par')) {
            $columnsToAddFK[] = 'valide_par';
        }
        if (Schema::hasColumn('proformas', 'annule_par')) {
            $columnsToAddFK[] = 'annule_par';
        }

        if (empty($columnsToAddFK)) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            // SQLite a des limitations avec les contraintes de clés étrangères
            // Les contraintes seront validées au niveau de l'application
            return;
        }

        // Pour MySQL/PostgreSQL, ajouter les contraintes
        Schema::table('proformas', function (Blueprint $table) use ($columnsToAddFK) {
            if (in_array('confirme_par', $columnsToAddFK)) {
                try {
                    $table->foreign('confirme_par', 'proformas_confirme_par_fk')
                        ->references('id')
                        ->on('users')
                        ->onDelete('set null');
                } catch (\Exception $e) {
                    // La contrainte existe peut-être déjà
                }
            }
            
            if (in_array('valide_par', $columnsToAddFK)) {
                try {
                    $table->foreign('valide_par', 'proformas_valide_par_fk')
                        ->references('id')
                        ->on('users')
                        ->onDelete('set null');
                } catch (\Exception $e) {
                    // La contrainte existe peut-être déjà
                }
            }
            
            if (in_array('annule_par', $columnsToAddFK)) {
                try {
                    $table->foreign('annule_par', 'proformas_annule_par_fk')
                        ->references('id')
                        ->on('users')
                        ->onDelete('set null');
                } catch (\Exception $e) {
                    // La contrainte existe peut-être déjà
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('proformas')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        Schema::table('proformas', function (Blueprint $table) {
            try {
                $table->dropForeign(['confirme_par']);
            } catch (\Exception $e) {
                // La contrainte n'existe peut-être pas
            }
            
            try {
                $table->dropForeign(['valide_par']);
            } catch (\Exception $e) {
                // La contrainte n'existe peut-être pas
            }
            
            try {
                $table->dropForeign(['annule_par']);
            } catch (\Exception $e) {
                // La contrainte n'existe peut-être pas
            }
        });
    }
};
