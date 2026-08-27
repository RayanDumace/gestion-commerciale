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
        if (Schema::hasTable('villes')) {
            return;
        }

        Schema::create('villes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('nom', 150); // Limité à 150 pour l'index composite avec pays
            $table->string('pays', 50)->nullable(); // Limité à 50 pour l'index composite
            $table->string('code_postal', 20)->nullable();
            $table->string('zone_horaire', 50)->nullable();
            $table->json('langues_officielles')->nullable();
            $table->string('monnaie', 10)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->text('notes')->nullable();
            $table->text('description')->nullable();
            $table->string('site_web', 255)->nullable();
            $table->string('email_contact', 255)->nullable();
            $table->string('telephone_contact', 20)->nullable();
            $table->text('adresse_contact')->nullable();
            $table->boolean('zone_livraison')->default(true);
            $table->string('transporteur_principal', 255)->nullable();
            $table->json('conditions_livraison')->nullable();
            $table->json('restrictions_livraison')->nullable();
            $table->json('horaires_livraison')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            // Index avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->index(['nom', 'pays'], 'villes_nom_pays_idx');
            $table->index(['actif'], 'villes_actif_idx');
            $table->index(['zone_livraison'], 'villes_zone_livraison_idx');

            // Clés étrangères avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->foreign('created_by', 'villes_created_by_fk')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
            $table->foreign('updated_by', 'villes_updated_by_fk')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('villes')) {
            return;
        }

        // Supprimer les clés étrangères si elles existent
        try {
            Schema::table('villes', function (Blueprint $table) {
                $table->dropForeign(['created_by']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        try {
            Schema::table('villes', function (Blueprint $table) {
                $table->dropForeign(['updated_by']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        Schema::dropIfExists('villes');
    }
};
