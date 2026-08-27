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
        Schema::create('ecritures_comptables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->nullable()->constrained('facture_vente_directs')->onDelete('cascade');
            $table->string('numero', 50)->unique();
            $table->date('date_ecriture');
            $table->text('libelle');
            $table->decimal('montant', 15, 2);
            $table->enum('statut', ['brouillon', 'validée', 'annulée'])->default('brouillon');
            $table->timestamps();

            // Index pour optimiser les recherches
            $table->index(['facture_id', 'date_ecriture']);
            $table->index(['statut', 'date_ecriture']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ecritures_comptables');
    }
};
