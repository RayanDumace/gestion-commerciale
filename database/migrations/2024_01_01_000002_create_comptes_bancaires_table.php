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
        Schema::create('comptes_bancaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banque_id')->constrained('banques')->onDelete('cascade');
            $table->string('numero_compte', 50)->unique();
            $table->string('intitule', 100);
            $table->enum('type_compte', ['courant', 'epargne', 'professionnel'])->default('courant');
            $table->decimal('solde', 15, 2)->default(0.00);
            $table->string('devise', 3)->nullable();
            $table->date('date_ouverture');
            $table->date('date_fermeture')->nullable();
            $table->enum('statut', ['actif', 'ferme', 'bloque'])->default('actif');
            $table->decimal('plafond_retrait', 15, 2)->nullable();
            $table->decimal('plafond_virement', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['banque_id', 'statut']);
            $table->index(['numero_compte', 'type_compte']);
            $table->index(['devise', 'solde']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comptes_bancaires');
    }
};
