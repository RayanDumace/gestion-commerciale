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
        if (Schema::hasTable('conditionnements')) {
            // Si la table existe déjà, supprimer l'ancien index s'il existe et créer un nouveau avec longueur partielle
            try {
                DB::statement('DROP INDEX cond_libelle_idx ON conditionnements');
            } catch (\Exception $e) {
                // Ignorer si l'index n'existe pas
            }
            try {
                // Supprimer aussi l'index auto-généré par Laravel s'il existe
                DB::statement('DROP INDEX conditionnements_libelle_index ON conditionnements');
            } catch (\Exception $e) {
                // Ignorer si l'index n'existe pas
            }
            try {
                // Créer l'index - syntaxe différente selon le driver
                if (DB::getDriverName() === 'sqlite') {
                    // SQLite ne supporte pas les index fonctionnels
                    DB::statement('CREATE INDEX cond_libelle_idx ON conditionnements (libelle)');
                } else {
                    // MySQL supporte les index avec longueur partielle
                    DB::statement('CREATE INDEX cond_libelle_idx ON conditionnements (libelle(100))');
                }
            } catch (\Exception $e) {
                // Ignorer si l'index existe déjà
            }

            try {
                Schema::table('conditionnements', function (Blueprint $table) {
                    $table->index('actif', 'cond_actif_idx');
                });
            } catch (\Exception $e) {
                // L'index existe peut-être déjà
            }

            return;
        }

        Schema::create('conditionnements', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 191); // Limité à 191 pour l'index
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            // Index pour les performances avec noms courts
            $table->index('actif', 'cond_actif_idx');
        });

        // Créer l'index - syntaxe différente selon le driver
        if (DB::getDriverName() === 'sqlite') {
            // SQLite ne supporte pas les index fonctionnels
            DB::statement('CREATE INDEX cond_libelle_idx ON conditionnements (libelle)');
        } else {
            // MySQL supporte les index avec longueur partielle
            DB::statement('CREATE INDEX cond_libelle_idx ON conditionnements (libelle(100))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('conditionnements')) {
            return;
        }

        Schema::dropIfExists('conditionnements');
    }
};
