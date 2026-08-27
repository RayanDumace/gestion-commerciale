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
        // Ajouter les contraintes de clés étrangères
        Schema::table('entrees_stock', function (Blueprint $table) {
            $table->foreign('entrepot_id')->references('id')->on('agences')->onDelete('restrict');
        });

        Schema::table('lignes_entree_stock', function (Blueprint $table) {
            $table->foreign('entree_stock_id')->references('id')->on('entrees_stock')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('restrict');
            $table->foreign('categorie_id')->references('id')->on('categorie_articles')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer les contraintes de clés étrangères
        Schema::table('lignes_entree_stock', function (Blueprint $table) {
            $table->dropForeign(['entree_stock_id']);
            $table->dropForeign(['article_id']);
            $table->dropForeign(['categorie_id']);
        });

        Schema::table('entrees_stock', function (Blueprint $table) {
            $table->dropForeign(['entrepot_id']);
        });
    }
};
