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
        Schema::create('clotures_journalieres', function (Blueprint $table) {
            $table->id();
            $table->date('date_cloture');
            $table->foreignId('agence_id')->nullable()->constrained('agences')->onDelete('set null');
            $table->foreignId('caisse_id')->nullable()->constrained('caisses')->onDelete('set null');
            
            // Statistiques
            $table->decimal('encaissements', 15, 2)->default(0);
            $table->decimal('decaissements', 15, 2)->default(0);
            $table->decimal('solde_initial', 15, 2)->default(0);
            $table->decimal('solde_final', 15, 2)->default(0);
            $table->integer('nombre_mouvements')->default(0);
            
            // Statut de la clôture
            $table->enum('statut', ['en_attente', 'validee', 'annulee'])->default('en_attente');
            
            // Validation
            $table->foreignId('valide_par')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('date_validation')->nullable();
            
            // Détails supplémentaires (JSON)
            $table->json('donnees_factures')->nullable(); // Factures de la journée
            $table->json('donnees_encaissements')->nullable(); // Encaissements par mode
            $table->json('donnees_decaissements')->nullable(); // Décaissements par nature
            $table->json('mouvements_ids')->nullable(); // IDs des mouvements inclus
            
            // Commentaire
            $table->text('commentaire')->nullable();
            
            $table->timestamps();
            
            // Index pour recherche rapide
            $table->index(['date_cloture', 'statut']);
            $table->index(['agence_id', 'date_cloture']);
            $table->index(['caisse_id', 'date_cloture']);
            
            // Contrainte unique : une seule clôture par date/caisse (si caisse_id est défini)
            // Note: Pour les clôtures globales par agence, on utilise une contrainte conditionnelle
            // qui sera gérée au niveau application (une clôture globale par date/agence)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clotures_journalieres');
    }
};
