<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('chiffres_affaires', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('client_id')->nullable()->constrained();
            $table->foreignId('acheteur')->nullable();
            $table->foreignId('commercial_id')->nullable()->constrained();
            $table->foreignId('vendeur_id')->nullable()->constrained();
            $table->foreignId('facturier_id')->nullable()->constrained();
            $table->foreignId('article_id')->nullable()->constrained();
            $table->foreignId('categorie_id')->nullable()->constrained();
            $table->string('mode_paiement')->nullable();
            $table->decimal('montant', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('chiffres_affaires');
    }
};