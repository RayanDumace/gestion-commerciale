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
        Schema::table('entrees_stock', function (Blueprint $table) {
            // Champs d'audit
            $table->unsignedBigInteger('cree_par')->nullable()->after('source_autre');
            $table->unsignedBigInteger('modifie_par')->nullable()->after('cree_par');
            $table->unsignedBigInteger('supprime_par')->nullable()->after('modifie_par');
            $table->timestamp('supprime_le')->nullable()->after('supprime_par');

            // Clés étrangères
            $table->foreign('cree_par')->references('id')->on('users')->onDelete('set null');
            $table->foreign('modifie_par')->references('id')->on('users')->onDelete('set null');
            $table->foreign('supprime_par')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entrees_stock', function (Blueprint $table) {
            // Supprimer les clés étrangères d'abord
            $table->dropForeign(['cree_par']);
            $table->dropForeign(['modifie_par']);
            $table->dropForeign(['supprime_par']);

            // Supprimer les colonnes
            $table->dropColumn(['cree_par', 'modifie_par', 'supprime_par', 'supprime_le']);
        });
    }
};

