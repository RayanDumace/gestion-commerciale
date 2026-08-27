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
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('nom');
            $table->foreignId('categorie_id')->constrained('categorie_articles')->onDelete('cascade');
            $table->string('compte')->nullable();
            $table->text('description')->nullable();
            $table->string('unite');
            $table->string('type')->nullable();
            $table->foreignId('localisation')->nullable()->constrained('agences')->onDelete('set null');
            $table->integer('stock_min')->nullable();
            $table->integer('stock_max')->nullable();
            $table->decimal('prix_achat', 12, 2)->nullable();
            $table->decimal('prix_vente_ht', 12, 2)->nullable();
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->boolean('actif')->default(true);
            $table->decimal('remise', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
