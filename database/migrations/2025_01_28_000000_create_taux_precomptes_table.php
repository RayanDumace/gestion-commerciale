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
        Schema::create('taux_precomptes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 255);
            $table->text('description')->nullable();
            $table->decimal('taux_precompte', 5, 2);
            $table->enum('type_precompte', ['standard', 'reduit', 'exonere', 'special'])->default('standard');
            $table->enum('categorie_client', ['particulier', 'professionnel', 'gros_client', 'distributeur', 'tous'])->default('tous');
            $table->decimal('montant_minimum', 15, 2)->nullable();
            $table->decimal('montant_maximum', 15, 2)->nullable();
            $table->boolean('actif')->default(true);
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->string('compte_comptable', 20)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Index
            $table->index(['actif', 'date_debut', 'date_fin']);
            $table->index(['type_precompte', 'categorie_client']);
            $table->index('code');

            // Clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taux_precomptes');
    }
};
