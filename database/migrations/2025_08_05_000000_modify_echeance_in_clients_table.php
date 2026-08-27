<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('clients')) {
            return;
        }

        // Ajouter delai_echeance si elle n'existe pas
        if (!Schema::hasColumn('clients', 'delai_echeance')) {
            $afterColumn = 'echeance';
            if (!Schema::hasColumn('clients', 'echeance')) {
                $afterColumn = 'solde';
                if (!Schema::hasColumn('clients', 'solde')) {
                    $afterColumn = null;
                }
            }

            Schema::table('clients', function (Blueprint $table) use ($afterColumn) {
                if ($afterColumn) {
                    $table->integer('delai_echeance')->default(30)->after($afterColumn);
                } else {
                    $table->integer('delai_echeance')->default(30);
                }
            });

            // Migrer les données existantes
            \Illuminate\Support\Facades\DB::statement('UPDATE clients SET delai_echeance = 30 WHERE delai_echeance IS NULL');
        }

        // Supprimer l'ancien champ echeance s'il existe
        if (Schema::hasColumn('clients', 'echeance')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('echeance');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('clients')) {
            return;
        }

        // Ajouter echeance si elle n'existe pas
        if (!Schema::hasColumn('clients', 'echeance')) {
            $afterColumn = 'solde';
            if (!Schema::hasColumn('clients', 'solde')) {
                $afterColumn = null;
            }

            Schema::table('clients', function (Blueprint $table) use ($afterColumn) {
                if ($afterColumn) {
                    $table->date('echeance')->nullable()->after($afterColumn);
                } else {
                    $table->date('echeance')->nullable();
                }
            });
        }

        // Supprimer delai_echeance si elle existe
        if (Schema::hasColumn('clients', 'delai_echeance')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('delai_echeance');
            });
        }
    }
};
