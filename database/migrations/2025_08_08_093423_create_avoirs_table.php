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
        Schema::create('avoirs', function (Blueprint $table) {
            $table->id();
            $table->string('code_avoir')->unique();
            $table->date('date_avoir');
            $table->foreignId('client_id')->constrained('clients')->onDelete('cascade');
            $table->foreignId('facture_reference')->constrained('facture_vente_directs')->onDelete('cascade');
            $table->string('motif');
            $table->decimal('montant_ht', 15, 2);
            $table->decimal('montant_tva', 15, 2);
            $table->decimal('montant_ttc', 15, 2);
            $table->text('observations')->nullable();
            $table->enum('statut', ['en_attente', 'valide', 'annule'])->default('en_attente');
            $table->string('motif_annulation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('avoirs');
    }
};