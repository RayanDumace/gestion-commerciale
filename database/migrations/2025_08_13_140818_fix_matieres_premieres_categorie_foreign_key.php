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
        // Supprimer l'ancienne contrainte de clé étrangère
        Schema::table('matieres_premieres', function (Blueprint $table) {
            $table->dropForeign(['categorie_id']);
        });

        // Ajouter la nouvelle contrainte vers categories_mp
        Schema::table('matieres_premieres', function (Blueprint $table) {
            $table->foreign('categorie_id')->references('id')->on('categories_mp')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer la nouvelle contrainte
        Schema::table('matieres_premieres', function (Blueprint $table) {
            $table->dropForeign(['categorie_id']);
        });

        // Remettre l'ancienne contrainte
        Schema::table('matieres_premieres', function (Blueprint $table) {
            $table->foreign('categorie_id')->references('id')->on('categorie_articles')->onDelete('restrict');
        });
    }
};
