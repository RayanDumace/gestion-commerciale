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
        Schema::create('remise_motif', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('remise_id');
            $table->unsignedBigInteger('motif_remise_id');
            $table->timestamps();

            // Clés étrangères
            $table->foreign('remise_id')->references('id')->on('remises')->onDelete('cascade');
            $table->foreign('motif_remise_id')->references('id')->on('motifs_remise')->onDelete('cascade');

            // Index unique pour éviter les doublons
            $table->unique(['remise_id', 'motif_remise_id']);

            // Index pour les performances
            $table->index('remise_id');
            $table->index('motif_remise_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('remise_motif');
    }
};
