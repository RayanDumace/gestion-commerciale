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
        Schema::table('articles', function (Blueprint $table) {
            // Champs pour la synchronisation inverse
            $table->string('source_sync')->nullable()->comment('mp, marchandise, ou null si pas de source');
            $table->unsignedBigInteger('matiere_premiere_id')->nullable();
            $table->unsignedBigInteger('marchandise_id')->nullable();
            $table->timestamp('last_sync_at')->nullable();

            // Index pour améliorer les performances
            $table->index(['source_sync', 'matiere_premiere_id']);
            $table->index(['source_sync', 'marchandise_id']);
            $table->index('last_sync_at');

            // Clés étrangères
            $table->foreign('matiere_premiere_id')->references('id')->on('matieres_premieres')->onDelete('set null');
            $table->foreign('marchandise_id')->references('id')->on('marchandises')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['matiere_premiere_id']);
            $table->dropForeign(['marchandise_id']);
            $table->dropIndex(['source_sync', 'matiere_premiere_id']);
            $table->dropIndex(['source_sync', 'marchandise_id']);
            $table->dropIndex(['last_sync_at']);
            $table->dropColumn(['source_sync', 'matiere_premiere_id', 'marchandise_id', 'last_sync_at']);
        });
    }
};
