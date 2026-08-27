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
        Schema::create('comptes_comptables_tresorerie', function (Blueprint $table) {
            $table->id();
            $table->string('code_comptable', 10)->unique();
            $table->string('libelle_comptable', 100);
            $table->enum('type_tresorerie', ['banque', 'caisse', 'electronique', 'cheque', 'virement', 'autre']);
            $table->string('classe_comptable', 10);
            $table->string('devise', 3)->nullable();
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->integer('ordre_affichage')->default(0);
            $table->timestamps();
            $table->softDeletes();

            // Index
            $table->index(['type_tresorerie', 'actif']);
            $table->index(['classe_comptable']);
            $table->index(['devise']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comptes_comptables_tresorerie');
    }
};
