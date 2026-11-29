<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Une tournée regroupe plusieurs livraisons, une par bordereau.
     * Chaque arrêt de la tournée porte son propre BL et son propre rapport de livraison.
     */
    public function up(): void
    {
        Schema::create('tournees', function (Blueprint $table): void {
            $table->id();
            $table->string('code_tournee')->unique();
            $table->date('date_tournee');
            $table->foreignId('agence_id')->nullable();
            $table->foreignId('transporteur_id')->nullable();
            $table->string('statut', 30)->default('brouillon');
            $table->boolean('geolocalisation')->default(false);
            $table->text('observations')->nullable();
            $table->timestamp('date_debut')->nullable();
            $table->timestamp('date_effective')->nullable();
            $table->foreignId('commence_par')->nullable();
            $table->foreignId('termine_par')->nullable();
            $table->foreignId('annule_par')->nullable();
            $table->timestamp('date_annulation')->nullable();
            $table->text('motif_annulation')->nullable();
            $table->timestamps();
        });

        Schema::table('livraisons', function (Blueprint $table): void {
            $table->unsignedBigInteger('tournee_id')->nullable()->after('id')->index();
            $table->unsignedInteger('ordre_tournee')->nullable()->after('tournee_id');
            $table->text('rapport_livraison')->nullable()->after('remarques_livraison');
            $table->string('receptionnaire')->nullable()->after('rapport_livraison');
        });

        Schema::table('lignes_livraison', function (Blueprint $table): void {
            $table->integer('quantite_livree')->nullable()->after('quantite');
        });
    }

    public function down(): void
    {
        Schema::table('lignes_livraison', function (Blueprint $table): void {
            $table->dropColumn('quantite_livree');
        });

        Schema::table('livraisons', function (Blueprint $table): void {
            $table->dropIndex(['tournee_id']);
            $table->dropColumn(['tournee_id', 'ordre_tournee', 'rapport_livraison', 'receptionnaire']);
        });

        Schema::dropIfExists('tournees');
    }
};
