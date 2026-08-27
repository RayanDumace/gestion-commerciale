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
            // Rendre le champ compte_comptable nullable pour permettre la synchronisation des marchandises
            $table->string('compte_comptable')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorie_articles', function (Blueprint $table) {
            // Remettre le champ compte_comptable comme NOT NULL
            $table->string('compte_comptable')->nullable(false)->change();
        });
    }
};
