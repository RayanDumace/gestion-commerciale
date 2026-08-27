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
        Schema::create('bordereaux_livraison', function (Blueprint $table) {
            $table->id();
            $table->string('numero_bordereau')->unique();
            $table->date('date_bordereau');
            $table->foreignId('client_id')->constrained('clients')->onDelete('cascade');
            $table->foreignId('facture_id')->constrained('facture_vente_directs')->onDelete('cascade');
            $table->string('numero_livraison');
            $table->text('adresse_livraison');
            $table->string('contact_livraison');
            $table->integer('total_articles');
            $table->decimal('montant_ht', 15, 2);
            $table->decimal('montant_ttc', 15, 2);
            $table->foreignId('transporteur_id')->nullable()->constrained('transporteurs')->onDelete('set null');
            $table->date('date_livraison_prevue');
            $table->time('heure_livraison')->nullable();
            $table->text('observations')->nullable();
            $table->enum('statut', ['en_attente', 'valide', 'livre', 'annule'])->default('en_attente');
            $table->foreignId('valide_par')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('date_validation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bordereaux_livraison');
    }
};
