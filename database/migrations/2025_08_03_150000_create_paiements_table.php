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
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_vente_direct_id')->constrained()->onDelete('cascade');
            $table->foreignId('mode_paiement_id')->constrained('mode_paiements');
            $table->decimal('montant', 15, 2);
            $table->date('date_paiement');
            $table->string('reference')->nullable();
            $table->text('observations')->nullable();
            $table->foreignId('utilisateur_id')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
