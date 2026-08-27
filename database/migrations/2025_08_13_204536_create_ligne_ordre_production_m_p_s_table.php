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
        Schema::create('ligne_ordre_production_m_p_s', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordre_production_m_p_id')->constrained('ordre_production_m_p_s')->onDelete('cascade');
            $table->foreignId('composant_id');
            $table->enum('composant_type', ['matiere_premiere', 'marchandise'])->default('matiere_premiere');
            $table->decimal('quantite_requise', 10, 2);
            $table->decimal('quantite_consommee', 10, 2)->default(0);
            $table->string('unite');
            $table->decimal('prix_unitaire', 10, 2)->default(0);
            $table->decimal('cout_total', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Index
            $table->index('ordre_production_m_p_id');
            $table->index(['composant_id', 'composant_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_ordre_production_m_p_s');
    }
};
