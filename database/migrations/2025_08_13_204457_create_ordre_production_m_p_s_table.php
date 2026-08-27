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
        Schema::create('ordre_production_m_p_s', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('matiere_premiere_id')->constrained('matieres_premieres')->onDelete('cascade');
            $table->decimal('quantite_a_produire', 10, 2);
            $table->decimal('quantite_produite', 10, 2)->default(0);
            $table->datetime('date_debut')->nullable();
            $table->datetime('date_fin_prevue');
            $table->datetime('date_fin_reelle')->nullable();
            $table->enum('statut', ['en_attente', 'en_cours', 'termine', 'annule'])->default('en_attente');
            $table->enum('priorite', ['basse', 'normale', 'haute', 'urgente'])->default('normale');
            $table->text('instructions')->nullable();
            $table->text('observations')->nullable();
            $table->decimal('cout_estime', 10, 2)->default(0);
            $table->decimal('cout_reel', 10, 2)->default(0);
            $table->foreignId('responsable_id')->nullable()->constrained('users')->onDelete('set null');
            $table->decimal('temps_estime_heures', 8, 2)->default(0);
            $table->decimal('temps_reel_heures', 8, 2)->default(0);
            $table->decimal('rendement', 5, 2)->default(0);
            $table->decimal('qualite', 5, 2)->default(100);
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index(['statut', 'priorite']);
            $table->index(['date_debut', 'date_fin_prevue']);
            $table->index('matiere_premiere_id');
            $table->index('responsable_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ordre_production_m_p_s');
    }
};
