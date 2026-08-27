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
        Schema::create('categorie_articles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->foreignId('categorie_parent_id')->nullable()->constrained('categorie_articles')->nullOnDelete();
            $table->enum('conditionnement', ['pièce', 'kg', 'litre', 'mètre', 'boîte', 'autre']);
            $table->string('compte_comptable');
            $table->float('taux_tva')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categorie_articles');
    }
};