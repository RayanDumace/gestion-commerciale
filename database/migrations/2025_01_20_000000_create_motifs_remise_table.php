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
        Schema::create('motifs_remise', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 255);
            $table->text('description')->nullable();
            $table->string('categorie', 50)->default('general'); // general, promotion, fidélité, etc.
            $table->string('icone', 50)->nullable(); // emoji ou nom d'icône
            $table->string('couleur', 20)->default('blue'); // couleur pour l'affichage
            $table->boolean('actif')->default(true);
            $table->integer('ordre')->default(0); // pour l'ordre d'affichage
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Index
            $table->index('code');
            $table->index('categorie');
            $table->index('actif');
            $table->index('ordre');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motifs_remise');
    }
};
