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
        Schema::create('facture_vente_directs', function (Blueprint $table) {
            $table->id();
            $table->string('code_facture')->unique(); // FACVTD+date+heure à la seconde près
            $table->unsignedBigInteger('client_id')->nullable(); // ID du client si c'est un client existant
            $table->string('client_detail')->nullable(); // Détails du client comptoir
            $table->unsignedBigInteger('commercial_id')->nullable(); // ID du commercial
            $table->string('acheteur'); // Nom de l'acheteur
            $table->string('vendeur'); // Nom du vendeur
            $table->decimal('remise', 5, 2)->default(0); // Remise globale en pourcentage
            $table->decimal('escompte', 5, 2)->default(0); // Escompte global en pourcentage
            $table->decimal('tva', 5, 2)->default(0); // TVA globale en pourcentage
            $table->decimal('acompte', 15, 2)->default(0); // Acompte versé
            $table->string('mode_paiement'); // Mode de paiement (espèces, chèque, carte, etc.)
            $table->decimal('total_ht', 15, 2)->default(0); // Total hors taxes
            $table->decimal('total_ttc', 15, 2)->default(0); // Total toutes taxes comprises
            $table->date('date_facture')->default(now()); // Date de la facture
            $table->text('commentaire')->nullable(); // Commentaires additionnels
            $table->enum('statut', ['brouillon', 'validée', 'annulée'])->default('brouillon');
            $table->timestamps();

            // Clés étrangères
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
            $table->foreign('commercial_id')->references('id')->on('commerciaux')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facture_vente_directs');
    }
};