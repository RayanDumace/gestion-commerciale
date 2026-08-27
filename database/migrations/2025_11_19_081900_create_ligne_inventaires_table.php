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
        if (Schema::hasTable('ligne_inventaires')) {
            return;
        }

        Schema::create('ligne_inventaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventaire_id')->constrained('inventaires')->onDelete('cascade');
            $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
            $table->foreignId('entrepot_id')->nullable()->constrained('agences')->onDelete('set null');
            $table->decimal('stock_theorique', 15, 2)->default(0);
            $table->decimal('stock_reel', 15, 2)->nullable();
            $table->decimal('ecart', 15, 2)->default(0);
            $table->decimal('prix_unitaire', 15, 2)->default(0);
            $table->decimal('valeur_ecart', 15, 2)->default(0);
            $table->string('unite')->nullable();
            $table->boolean('conforme')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_inventaires');
    }
};
