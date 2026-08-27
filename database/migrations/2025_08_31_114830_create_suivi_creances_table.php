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
        Schema::create('suivi_creances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained('facture_vente_directs')->onDelete('cascade');
            $table->foreignId('client_id')->constrained('clients')->onDelete('cascade');
            $table->decimal('montant_initial', 15, 2);
            $table->decimal('acompte_initial', 15, 2)->default(0);
            $table->decimal('montant_restant', 15, 2);
            $table->decimal('pourcentage_paye', 5, 2)->default(0);
            $table->enum('statut_suivi', ['actif', 'en_retard', 'recouvrement', 'solde'])->default('actif');
            $table->date('date_dernier_paiement')->nullable();
            $table->date('date_derniere_relance')->nullable();
            $table->integer('nombre_relances')->default(0);
            $table->integer('nombre_rappel')->default(0);
            $table->text('commentaires_suivi')->nullable();
            $table->timestamps();

            // Index pour optimiser les performances
            $table->index('facture_id');
            $table->index('client_id');
            $table->index('statut_suivi');
            $table->index('date_dernier_paiement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suivi_creances');
    }
};
