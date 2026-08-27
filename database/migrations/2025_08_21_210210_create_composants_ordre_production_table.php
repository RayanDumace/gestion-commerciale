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
        if (Schema::hasTable('composants_ordre_production')) {
            return;
        }

        Schema::create('composants_ordre_production', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordre_production_id');
            $table->foreignId('article_id');
            $table->decimal('quantite_requise', 15, 3);
            $table->decimal('quantite_consommee', 15, 3)->default(0);
            $table->decimal('cout_unitaire', 15, 2)->default(0);
            $table->decimal('cout_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Index unique avec nom court pour éviter la limite MySQL de 64 caractères
            $table->unique(['ordre_production_id', 'article_id'], 'cop_ordre_article_unique');

            // Foreign keys avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->foreign('ordre_production_id', 'cop_ordre_prod_fk')
                ->references('id')
                ->on('ordres_production')
                ->onDelete('cascade');
            $table->foreign('article_id', 'cop_article_fk')
                ->references('id')
                ->on('articles')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('composants_ordre_production')) {
            return;
        }

        // Supprimer les clés étrangères si elles existent
        try {
            Schema::table('composants_ordre_production', function (Blueprint $table) {
                $table->dropForeign(['ordre_production_id']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        try {
            Schema::table('composants_ordre_production', function (Blueprint $table) {
                $table->dropForeign(['article_id']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        Schema::dropIfExists('composants_ordre_production');
    }
};
