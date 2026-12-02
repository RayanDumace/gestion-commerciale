<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tache_articles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('tache_id');
            $table->uuid('tache_uuid');
            $table->unsignedBigInteger('article_id');
            $table->uuid('article_uuid');
            $table->decimal('quantite_prevue', 12, 2)->default(0);
            $table->decimal('quantite_consommee', 12, 2)->default(0);
            $table->decimal('quantite_retournee', 12, 2)->default(0);
            $table->boolean('retourner_en_fin')->default(false);
            $table->string('unite', 32)->nullable();
            $table->unsignedBigInteger('sortie_stock_id')->nullable();
            $table->uuid('sortie_stock_uuid')->nullable();
            $table->unsignedBigInteger('entree_stock_retour_id')->nullable();
            $table->uuid('entree_stock_retour_uuid')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tache_uuid', 'article_uuid']);
            $table->index('article_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_articles');
    }
};
