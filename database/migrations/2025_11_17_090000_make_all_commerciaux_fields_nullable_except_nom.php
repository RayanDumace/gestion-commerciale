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
        Schema::table('commerciaux', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
            $table->string('prenom')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->string('telephone')->nullable()->change();
            $table->string('telephone_portable')->nullable()->change();
            $table->string('matricule')->nullable()->change();
            $table->date('date_embauche')->nullable()->change();
            $table->string('statut')->nullable()->change();
            $table->string('poste')->nullable()->change();
            $table->string('departement')->nullable()->change();
            $table->string('superviseur')->nullable()->change();
            $table->text('adresse')->nullable()->change();
            $table->string('ville')->nullable()->change();
            $table->string('pays')->nullable()->change();
            $table->string('zone_geographique')->nullable()->change();
            $table->decimal('commission_base', 5, 2)->nullable()->change();
            $table->decimal('commission_supplementaire', 5, 2)->nullable()->change();
            $table->decimal('objectif_mensuel', 15, 2)->nullable()->change();
            $table->decimal('objectif_annuel', 15, 2)->nullable()->change();
            $table->decimal('chiffre_affaires_actuel', 15, 2)->nullable()->change();
            $table->string('banque')->nullable()->change();
            $table->string('numero_compte')->nullable()->change();
            $table->string('code_banque')->nullable()->change();
            $table->string('numero_cni')->nullable()->change();
            $table->date('date_naissance')->nullable()->change();
            $table->string('lieu_naissance')->nullable()->change();
            $table->string('sexe')->nullable()->change();
            $table->text('notes')->nullable()->change();
            $table->text('competences')->nullable()->change();
            $table->string('langues_parlees')->nullable()->change();
            $table->boolean('vehicule_personnel')->nullable()->change();
            $table->string('permis_conduire')->nullable()->change();
            $table->string('contact_urgence_nom')->nullable()->change();
            $table->string('contact_urgence_telephone')->nullable()->change();
            $table->string('contact_urgence_relation')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commerciaux', function (Blueprint $table) {
            $table->string('code')->nullable(false)->change();
        });
    }
};

