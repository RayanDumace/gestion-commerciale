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
        if (Schema::hasTable('ordre_production_marchandises')) {
            return;
        }

        Schema::create('ordre_production_marchandises', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('marchandise_id');
            $table->decimal('quantite_prevue', 10, 2);
            $table->decimal('quantite_produite', 10, 2)->default(0);
            $table->dateTime('date_debut_prevue');
            $table->dateTime('date_fin_prevue');
            $table->dateTime('date_debut_reelle')->nullable();
            $table->dateTime('date_fin_reelle')->nullable();
            $table->decimal('cout_prevue', 15, 2)->default(0);
            $table->decimal('cout_reel', 15, 2)->nullable();
            $table->decimal('cout_total', 15, 2)->default(0);
            $table->decimal('temps_prevue_heures', 8, 2)->default(0);
            $table->decimal('temps_reel_heures', 8, 2)->nullable();
            $table->decimal('qualite_prevue', 5, 2)->default(100);
            $table->decimal('qualite_reelle', 5, 2)->nullable();
            $table->enum('statut', ['planifie', 'en_cours', 'termine', 'annule', 'en_pause'])->default('planifie');
            $table->enum('priorite', ['basse', 'normale', 'haute', 'urgente'])->default('normale');
            $table->text('notes')->nullable();
            $table->foreignId('responsable_id')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->index(['statut', 'priorite'], 'opm_statut_priorite_idx');
            $table->index(['date_debut_prevue', 'date_fin_prevue'], 'opm_dates_prevues_idx');
            $table->index('marchandise_id', 'opm_marchandise_idx');
            $table->index('responsable_id', 'opm_responsable_idx');

            // Foreign keys avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->foreign('marchandise_id', 'opm_marchandise_fk')
                ->references('id')
                ->on('marchandises')
                ->onDelete('cascade');
            $table->foreign('responsable_id', 'opm_responsable_fk')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
            $table->foreign('created_by', 'opm_created_by_fk')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
            $table->foreign('updated_by', 'opm_updated_by_fk')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('ordre_production_marchandises')) {
            return;
        }

        // Supprimer les clés étrangères si elles existent
        try {
            Schema::table('ordre_production_marchandises', function (Blueprint $table) {
                $table->dropForeign(['marchandise_id']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        try {
            Schema::table('ordre_production_marchandises', function (Blueprint $table) {
                $table->dropForeign(['responsable_id']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        try {
            Schema::table('ordre_production_marchandises', function (Blueprint $table) {
                $table->dropForeign(['created_by']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        try {
            Schema::table('ordre_production_marchandises', function (Blueprint $table) {
                $table->dropForeign(['updated_by']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }
        
        Schema::dropIfExists('ordre_production_marchandises');
    }
};
