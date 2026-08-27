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
        Schema::create('mouvements_stock_production', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
            $table->foreignId('entrepot_id')->constrained('agences')->onDelete('cascade');
            $table->string('emplacement')->nullable();
            $table->enum('type_mouvement', ['entree', 'sortie', 'transfert', 'ajustement'])->default('entree');
            $table->decimal('quantite', 15, 3);
            $table->decimal('quantite_avant', 15, 3);
            $table->decimal('quantite_apres', 15, 3);
            $table->decimal('cout_unitaire', 15, 2)->default(0);
            $table->decimal('valeur_mouvement', 15, 2)->default(0);
            $table->string('reference')->nullable(); // Numéro de production, ordre, etc.
            $table->string('motif')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('utilisateur_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('date_mouvement');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mouvements_stock_production');
    }
};
