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
        if (!Schema::hasTable('sorties_stock')) {
            Schema::create('sorties_stock', function (Blueprint $table) {
                $table->id();
                $table->string('numero')->unique();
                $table->date('date_sortie');
                $table->string('motif');
                $table->foreignId('entrepot_id')->constrained('agences')->onDelete('cascade');
                $table->string('commentaire')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('lignes_sorties_stock')) {
            Schema::create('lignes_sorties_stock', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sortie_stock_id')->constrained('sorties_stock')->onDelete('cascade');
                $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
                $table->integer('quantite');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lignes_sorties_stock');
        Schema::dropIfExists('sorties_stock');
    }
};