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
        Schema::table('articles', function (Blueprint $table) {
            // Étendre les types d'articles pour inclure tous les types nécessaires
            $table->enum('type', [
                'marchandise',
                'matiere_premiere',
                'produit_fini',
                'emballage',
                'service',
                'autre'
            ])->default('marchandise')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // Revenir aux types d'origine
            $table->enum('type', ['marchandise', 'matiere_premiere'])->default('marchandise')->change();
        });
    }
};
