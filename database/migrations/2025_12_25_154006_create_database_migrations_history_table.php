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
        Schema::create('database_migrations_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agence_id')->nullable();
            $table->string('agence_identifiant')->nullable(); // Identifiant de l'agence source
            $table->date('date_migration'); // Date des données migrées
            $table->date('date_execution'); // Date d'exécution de la migration
            $table->string('statut')->default('en_cours'); // en_cours, reussie, echec
            $table->integer('nombre_tables')->default(0);
            $table->integer('nombre_enregistrements')->default(0);
            $table->text('tables_migrees')->nullable(); // JSON des tables migrées
            $table->text('erreurs')->nullable(); // JSON des erreurs éventuelles
            $table->text('details')->nullable(); // JSON avec détails supplémentaires
            $table->timestamp('debut_migration')->nullable();
            $table->timestamp('fin_migration')->nullable();
            $table->timestamps();

            // Index pour recherche rapide
            $table->index(['agence_id', 'date_migration']);
            $table->index(['date_execution']);
            $table->index(['statut']);
            
            // Clé unique pour éviter les doublons : une seule migration par agence et date
            $table->unique(['agence_id', 'date_migration', 'date_execution'], 'unique_agence_date_migration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('database_migrations_history');
    }
};
