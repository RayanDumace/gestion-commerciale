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
        Schema::create('magasiniers', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('prenom');
            $table->string('email')->unique()->nullable();
            $table->string('telephone')->nullable();
            $table->string('matricule')->unique()->nullable();
            $table->foreignId('agence_id')->constrained('agences')->onDelete('cascade');
            $table->enum('statut', ['actif', 'inactif', 'suspendu'])->default('actif');
            $table->enum('role', ['magasinier', 'superviseur', 'chef_magasin'])->default('magasinier');
            $table->date('date_affectation');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Index
            $table->index(['statut', 'agence_id']);
            $table->index('date_affectation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('magasiniers');
    }
};
