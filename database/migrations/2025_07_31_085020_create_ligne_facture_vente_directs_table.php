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
        Schema::create('ligne_facture_vente_directs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facture_vente_direct_id');
            $table->unsignedBigInteger('article_id');
            $table->decimal('quantite', 10, 2);
            $table->decimal('prix_vente_ht', 15, 2);
            $table->decimal('remise', 5, 2)->default(0); // Remise en pourcentage sur la ligne
            $table->decimal('tva', 5, 2)->default(0); // TVA en pourcentage sur la ligne
            $table->decimal('total_ligne_ht', 15, 2)->default(0);
            $table->decimal('total_ligne_ttc', 15, 2)->default(0);
            $table->timestamps();

            // Clés étrangères
            $table->foreign('facture_vente_direct_id')->references('id')->on('facture_vente_directs')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_facture_vente_directs');
    }
};