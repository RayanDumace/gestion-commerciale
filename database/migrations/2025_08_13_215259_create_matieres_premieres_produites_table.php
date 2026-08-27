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
        Schema::create('matieres_premieres_produites', function (Blueprint $table) {
            $table->id();
            $table->string('numero_production')->unique();
            $table->foreignId('ordre_production_m_p_id')->constrained('ordre_production_m_p_s')->onDelete('cascade');
            $table->foreignId('matiere_premiere_id')->constrained('matieres_premieres');
            $table->decimal('quantite_produite', 10, 2);
            $table->decimal('quantite_prevue', 10, 2);
            $table->decimal('ecart_quantite', 10, 2)->default(0);
            $table->decimal('rendement', 5, 2)->nullable(); // Pourcentage
            $table->decimal('cout_unitaire', 10, 2)->nullable();
            $table->decimal('cout_total', 10, 2)->nullable();
            $table->decimal('temps_production_heures', 8, 2)->nullable();
            $table->decimal('temps_prevue_heures', 8, 2)->nullable();
            $table->decimal('ecart_temps', 8, 2)->default(0);
            $table->decimal('qualite', 5, 2)->nullable(); // Pourcentage
            $table->text('observations')->nullable();
            $table->text('problemes_rencontres')->nullable();
            $table->string('operateur')->nullable();
            $table->string('atelier')->nullable();
            $table->string('machine')->nullable();
            $table->enum('statut_qualite', ['conforme', 'non_conforme', 'a_controler'])->default('conforme');
            $table->text('notes_qualite')->nullable();
            $table->timestamp('date_production');
            $table->timestamps();
            $table->softDeletes();

            // Index pour les performances
            $table->index(['ordre_production_m_p_id']);
            $table->index(['matiere_premiere_id']);
            $table->index(['date_production']);
            $table->index(['statut_qualite']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matieres_premieres_produites');
    }
};
