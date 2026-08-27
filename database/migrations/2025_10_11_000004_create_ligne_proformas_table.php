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
        Schema::create('ligne_proformas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('proforma_id');
            $table->unsignedBigInteger('article_id')->nullable();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->decimal('quantite', 10, 2);
            $table->string('unite')->nullable();
            $table->decimal('prix_vente_ht', 15, 2);
            $table->decimal('remise', 5, 2)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('total_ligne_ht', 15, 2)->default(0);
            $table->decimal('total_ligne_ttc', 15, 2)->default(0);
            $table->timestamps();

            // Clés étrangères
            $table->foreign('proforma_id')->references('id')->on('proformas')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_proformas');
    }
};

