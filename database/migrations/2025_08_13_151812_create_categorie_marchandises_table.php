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
        Schema::create('categorie_marchandises', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('categorie_parente_id')->nullable();
            $table->string('unite_mesure', 20)->default('PIECE');
            $table->decimal('taux_tva', 5, 2)->default(0.00);
            $table->string('compte_comptable', 20)->nullable();
            $table->enum('type_produit', ['PRODUIT_FINI', 'PRODUIT_SEMI_FINI', 'SOUS_TRAITANCE'])->default('PRODUIT_FINI');
            $table->enum('niveau_criticite', ['FAIBLE', 'MOYEN', 'ELEVE', 'CRITIQUE'])->default('MOYEN');
            $table->integer('delai_production_jours')->default(1);
            $table->decimal('cout_production_standard', 15, 2)->nullable();
            $table->decimal('marge_beneficiaire', 5, 2)->default(20.00);
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->foreign('categorie_parente_id')->references('id')->on('categorie_marchandises')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categorie_marchandises');
    }
};
