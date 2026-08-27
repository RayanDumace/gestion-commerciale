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
        Schema::table('ligne_facture_vente_directs', function (Blueprint $table) {
            // Supprimer la contrainte de clé étrangère existante
            $table->dropForeign(['article_id']);

            // Modifier la colonne pour permettre null
            $table->unsignedBigInteger('article_id')->nullable()->change();

            // Recréer la contrainte de clé étrangère avec onDelete('set null')
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ligne_facture_vente_directs', function (Blueprint $table) {
            // Supprimer la contrainte de clé étrangère
            $table->dropForeign(['article_id']);

            // Remettre la colonne comme non nullable
            $table->unsignedBigInteger('article_id')->nullable(false)->change();

            // Recréer la contrainte de clé étrangère originale
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('restrict');
        });
    }
};
