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
        Schema::create('livraisons', function (Blueprint $table) {
            $table->id();
            $table->string('code_livraison')->unique();
            $table->date('date_livraison');
            $table->foreignId('client_id')->constrained('clients')->onDelete('cascade');
            $table->foreignId('facture_id')->constrained('factures_vente_direct')->onDelete('cascade');
            $table->enum('type_livraison', ['complete', 'partielle', 'urgente', 'programmee']);
            $table->text('adresse_livraison');
            $table->string('contact_livraison');
            $table->foreignId('transporteur_id')->nullable()->constrained('transporteurs')->onDelete('set null');
            $table->date('date_prevue');
            $table->time('heure_prevue')->nullable();
            $table->date('date_effective')->nullable();
            $table->time('heure_effective')->nullable();
            $table->text('observations')->nullable();
            $table->enum('statut', ['en_preparation', 'en_cours', 'terminee', 'annulee'])->default('en_preparation');
            $table->text('signature_livreur')->nullable();
            $table->text('signature_client')->nullable();
            $table->text('remarques_livraison')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('livraisons');
    }
};
