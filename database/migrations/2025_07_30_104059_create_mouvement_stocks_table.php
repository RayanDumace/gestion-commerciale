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
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['entrée', 'sortie']);
            $table->date('date');
            $table->string('numero');
            $table->foreignId('article_id')->constrained()->onDelete('cascade');
            $table->foreignId('agence_id')->nullable()->constrained()->onDelete('set null');
            $table->integer('quantite');
            $table->decimal('prix_unitaire', 10, 2)->nullable();
            $table->decimal('montant_total_ht', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('mouvements_stock');
    }
};