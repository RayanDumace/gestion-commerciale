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
        Schema::create('alertes_creances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creance_id')->constrained('facture_vente_directs')->onDelete('cascade');
            $table->enum('type_alerte', ['rappel', 'relance', 'mise_en_demeure', 'recouvrement']);
            $table->date('date_alerte');
            $table->date('date_echeance');
            $table->decimal('montant_du', 15, 2);
            $table->integer('jours_retard')->default(0);
            $table->enum('statut_alerte', ['envoyee', 'lue', 'traitee'])->default('envoyee');
            $table->enum('mode_envoi', ['email', 'sms', 'courrier', 'telephone']);
            $table->text('contenu_message')->nullable();
            $table->text('reponse_client')->nullable();
            $table->timestamps();

            // Index pour optimiser les performances
            $table->index('creance_id');
            $table->index('type_alerte');
            $table->index('date_alerte');
            $table->index('statut_alerte');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alertes_creances');
    }
};
