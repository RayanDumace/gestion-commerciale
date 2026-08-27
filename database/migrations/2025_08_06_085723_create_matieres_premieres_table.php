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
        Schema::create('matieres_premieres', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->foreignId('categorie_id')->constrained('categorie_articles')->onDelete('restrict');
            $table->string('unite');
            $table->decimal('stock_min', 12, 2)->default(0);
            $table->decimal('prix_unitaire', 12, 2)->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('series_lots', function (Blueprint $table) {
            $table->id();
            $table->string('numero_lot')->unique();
            $table->foreignId('matiere_premiere_id')->constrained('matieres_premieres')->onDelete('cascade');
            $table->decimal('quantite', 12, 2);
            $table->decimal('prix_unitaire', 12, 2);
            $table->foreignId('fournisseur_id')->nullable()->constrained('clients')->onDelete('set null');
            $table->date('date_reception');
            $table->date('date_fabrication')->nullable();
            $table->date('date_peremption')->nullable();
            $table->string('numero_facture')->nullable();
            $table->text('observations')->nullable();
            $table->enum('statut', ['actif', 'epuise', 'perime'])->default('actif');
            $table->timestamps();
        });

        Schema::create('ordres_production', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('produit_id')->constrained('articles')->onDelete('restrict');
            $table->decimal('quantite', 12, 2);
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->enum('statut', ['en_attente', 'en_cours', 'termine', 'annule'])->default('en_attente');
            $table->enum('priorite', ['basse', 'normale', 'haute', 'urgente'])->default('normale');
            $table->text('instructions')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();
        });

        Schema::create('lignes_ordre_production', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordre_production_id')->constrained('ordres_production')->onDelete('cascade');
            $table->foreignId('matiere_premiere_id')->constrained('matieres_premieres')->onDelete('restrict');
            $table->decimal('quantite_requise', 12, 2);
            $table->decimal('quantite_consommee', 12, 2)->default(0);
            $table->string('unite');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lignes_ordre_production');
        Schema::dropIfExists('ordres_production');
        Schema::dropIfExists('series_lots');
        Schema::dropIfExists('matieres_premieres');
    }
};
