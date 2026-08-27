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
        Schema::create('entrees_stock', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->date('date_entree');
            $table->string('motif');
            $table->string('document_source')->nullable();
            $table->unsignedBigInteger('entrepot_id');
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->foreign('entrepot_id')->references('id')->on('agences')->onDelete('restrict');
        });

        Schema::create('lignes_entree_stock', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entree_stock_id');
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('categorie_id')->nullable();
            $table->decimal('quantite', 12, 2);
            $table->string('unite');
            $table->decimal('prix_achat', 12, 2)->nullable();
            $table->decimal('montant_total_ht', 14, 2)->nullable();
            $table->date('date_peremption')->nullable();
            $table->timestamps();

            $table->foreign('entree_stock_id')->references('id')->on('entrees_stock')->onDelete('cascade');
            $table->foreign('article_id')->references('id')->on('articles')->onDelete('restrict');
            $table->foreign('categorie_id')->references('id')->on('categorie_articles')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('lignes_entree_stock');
        Schema::dropIfExists('entrees_stock');
    }
};
