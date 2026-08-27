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
        Schema::create('stocks_par_entrepot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
            $table->foreignId('entrepot_id')->constrained('agences')->onDelete('cascade');
            $table->decimal('stock_actuel', 15, 3)->default(0);
            $table->decimal('stock_min', 15, 3)->nullable();
            $table->decimal('stock_max', 15, 3)->nullable();
            $table->decimal('seuil_alerte', 15, 3)->nullable();
            $table->timestamps();

            // Index pour les performances
            $table->index(['article_id', 'entrepot_id']);
            $table->index('stock_actuel');
            $table->index('seuil_alerte');

            // Contrainte d'unicité : un article ne peut avoir qu'une entrée par entrepôt
            $table->unique(['article_id', 'entrepot_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stocks_par_entrepot');
    }
};
