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
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            // Champs pour tracer qui a effectué chaque action
            $table->unsignedBigInteger('annule_par')->nullable()->after('date_annulation');
            $table->unsignedBigInteger('confirme_par')->nullable()->after('annule_par');
            $table->unsignedBigInteger('valide_par')->nullable()->after('confirme_par');
            
            // Ajouter les contraintes de clé étrangère vers la table users
            $table->foreign('annule_par')->references('id')->on('users')->onDelete('set null');
            $table->foreign('confirme_par')->references('id')->on('users')->onDelete('set null');
            $table->foreign('valide_par')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            // Supprimer les contraintes de clé étrangère
            $table->dropForeign(['annule_par']);
            $table->dropForeign(['confirme_par']);
            $table->dropForeign(['valide_par']);
            
            // Supprimer les colonnes
            $table->dropColumn(['annule_par', 'confirme_par', 'valide_par']);
        });
    }
};

