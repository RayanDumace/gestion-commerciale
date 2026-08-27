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
        Schema::create('stock_production', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
            $table->foreignId('entrepot_id')->constrained('agences')->onDelete('cascade');
            $table->string('emplacement')->nullable();
            $table->decimal('quantite_disponible', 15, 3)->default(0);
            $table->decimal('quantite_reservee', 15, 3)->default(0);
            $table->decimal('quantite_en_transit', 15, 3)->default(0);
            $table->decimal('quantite_totale', 15, 3)->default(0);
            $table->decimal('seuil_alerte', 15, 3)->default(0);
            $table->decimal('cout_moyen_unitaire', 15, 2)->default(0);
            $table->decimal('valeur_stock', 15, 2)->default(0);
            $table->date('date_derniere_entree')->nullable();
            $table->date('date_derniere_sortie')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['article_id', 'entrepot_id', 'emplacement']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_production');
    }
};
