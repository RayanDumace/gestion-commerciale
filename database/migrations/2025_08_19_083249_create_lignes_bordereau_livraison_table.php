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
        Schema::create('lignes_bordereau_livraison', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bordereau_livraison_id')->constrained('bordereaux_livraison')->onDelete('cascade');
            $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
            $table->integer('quantite_commande');
            $table->integer('quantite_livree')->default(0);
            $table->integer('quantite_partielle');
            $table->decimal('prix_unitaire', 15, 2);
            $table->decimal('montant_ht', 15, 2);
            $table->decimal('montant_tva', 15, 2);
            $table->decimal('montant_ttc', 15, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lignes_bordereau_livraison');
    }
};
