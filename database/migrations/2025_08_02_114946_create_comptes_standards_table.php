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
        Schema::create('comptes_standards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_standard_id')->constrained('plans_comptables_standards')->onDelete('cascade');
            $table->string('numero', 20);
            $table->string('libelle', 255);
            $table->enum('type', ['actif', 'passif', 'charge', 'produit', 'tresorerie']);
            $table->integer('niveau')->default(1);
            $table->string('parent_numero', 20)->nullable();
            $table->boolean('collectif')->default(false);
            $table->boolean('obligatoire')->default(false);
            $table->timestamps();

            // Index pour optimiser les recherches
            $table->index(['plan_standard_id', 'numero']);
            $table->index(['plan_standard_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comptes_standards');
    }
};
