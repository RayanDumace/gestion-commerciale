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
        Schema::create('types_avoir', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 255);
            $table->text('description')->nullable();
            $table->enum('categorie', ['retour_produit', 'erreur_facturation', 'remise_commerciale', 'erreur_prix', 'autre'])->default('autre');
            $table->boolean('actif')->default(true);
            $table->boolean('exige_justificatif')->default(false);
            $table->boolean('exige_autorisation')->default(false);
            $table->integer('delai_maximum_jours')->nullable(); // Délai maximum pour créer un avoir
            $table->decimal('montant_minimum', 15, 2)->nullable();
            $table->decimal('montant_maximum', 15, 2)->nullable();
            $table->string('compte_comptable', 20)->nullable();
            $table->string('journal_comptable', 10)->nullable();
            $table->integer('ordre_affichage')->default(0);
            $table->string('couleur', 7)->nullable(); // Code couleur hex
            $table->string('icone', 50)->nullable();
            $table->json('parametres_specifiques')->nullable();
            $table->text('notes_internes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Index
            $table->index('categorie');
            $table->index('actif');
            $table->index('ordre_affichage');
            $table->index('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('types_avoir');
    }
};
