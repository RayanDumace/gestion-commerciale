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
        Schema::table('categorie_articles', function (Blueprint $table) {
            // Rendre le champ conditionnement nullable
            $table->enum('conditionnement', ['pièce', 'kg', 'litre', 'mètre', 'boîte', 'carton', 'sachet', 'autre'])->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorie_articles', function (Blueprint $table) {
            // Remettre le champ conditionnement comme NOT NULL
            $table->enum('conditionnement', ['pièce', 'kg', 'litre', 'mètre', 'boîte', 'carton', 'sachet', 'autre'])->nullable(false)->change();
        });
    }
};
