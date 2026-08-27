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
        Schema::create('conversions_bordereau_factures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bordereau_id');
            $table->unsignedBigInteger('facture_id');
            $table->unsignedBigInteger('vendeur_id')->nullable();
            $table->unsignedBigInteger('mode_paiement_id')->nullable();
            $table->unsignedBigInteger('agence_id')->nullable();
            $table->date('date_conversion');
            $table->date('date_facture');
            $table->date('date_echeance');
            $table->decimal('montant_ht', 15, 2)->default(0);
            $table->decimal('montant_tva', 15, 2)->default(0);
            $table->decimal('montant_ttc', 15, 2)->default(0);
            $table->decimal('remise', 5, 2)->default(0);
            $table->text('conditions_paiement')->nullable();
            $table->text('observations')->nullable();
            $table->string('statut')->default('validee'); // validee, annulee
            $table->timestamps();

            // Contraintes de clé étrangère
            $table->foreign('bordereau_id')->references('id')->on('bordereaux_livraison')->onDelete('cascade');
            $table->foreign('facture_id')->references('id')->on('facture_vente_directs')->onDelete('cascade');
            $table->foreign('vendeur_id')->references('id')->on('vendeurs')->onDelete('set null');
            $table->foreign('mode_paiement_id')->references('id')->on('mode_paiements')->onDelete('set null');
            $table->foreign('agence_id')->references('id')->on('agences')->onDelete('set null');

            // Index pour les performances
            $table->index(['bordereau_id', 'facture_id']);
            $table->index('date_conversion');
            $table->index('statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversions_bordereau_factures');
    }
};
