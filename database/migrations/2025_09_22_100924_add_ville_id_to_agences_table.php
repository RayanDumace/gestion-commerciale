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
        Schema::table('agences', function (Blueprint $table) {
            // Ajouter le champ ville_id
            $table->unsignedBigInteger('ville_id')->nullable()->after('ville');

            // Ajouter la clé étrangère
            $table->foreign('ville_id')->references('id')->on('villes')->onDelete('set null');

            // Ajouter un index pour améliorer les performances
            $table->index('ville_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agences', function (Blueprint $table) {
            // Supprimer la clé étrangère et l'index
            $table->dropForeign(['ville_id']);
            $table->dropIndex(['ville_id']);

            // Supprimer la colonne
            $table->dropColumn('ville_id');
        });
    }
};
