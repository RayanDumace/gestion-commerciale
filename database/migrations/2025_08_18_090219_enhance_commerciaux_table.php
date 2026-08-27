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
            // Informations personnelles
            $table->string('prenom')->nullable()->after('nom');
            $table->string('email')->nullable()->after('prenom');
            $table->string('telephone')->nullable()->after('email');
            $table->string('telephone_portable')->nullable()->after('telephone');

            // Informations professionnelles
            $table->string('matricule')->nullable()->after('telephone_portable');
            $table->date('date_embauche')->nullable()->after('matricule');
            $table->enum('statut', ['actif', 'inactif', 'en_conge', 'licencie'])->default('actif')->after('date_embauche');
            $table->string('poste')->nullable()->after('statut');
            $table->string('departement')->nullable()->after('poste');
            $table->string('superviseur')->nullable()->after('departement');

            // Informations géographiques
            $table->text('adresse')->nullable()->after('superviseur');
            $table->string('ville')->nullable()->after('adresse');
            $table->string('pays')->default('Cameroun')->after('ville');
            $table->string('zone_geographique')->nullable()->after('pays');

            // Informations commerciales
            $table->decimal('commission_base', 5, 2)->default(0)->after('zone_geographique');
            $table->decimal('commission_supplementaire', 5, 2)->default(0)->after('commission_base');
            $table->decimal('objectif_mensuel', 15, 2)->default(0)->after('commission_supplementaire');
            $table->decimal('objectif_annuel', 15, 2)->default(0)->after('objectif_mensuel');
            $table->decimal('chiffre_affaires_actuel', 15, 2)->default(0)->after('objectif_annuel');

            // Informations bancaires
            $table->string('banque')->nullable()->after('chiffre_affaires_actuel');
            $table->string('numero_compte')->nullable()->after('banque');
            $table->string('code_banque')->nullable()->after('numero_compte');

            // Informations administratives
            $table->string('numero_cni')->nullable()->after('code_banque');
            $table->date('date_naissance')->nullable()->after('numero_cni');
            $table->string('lieu_naissance')->nullable()->after('date_naissance');
            $table->enum('sexe', ['M', 'F'])->nullable()->after('lieu_naissance');

            // Informations supplémentaires
            $table->text('notes')->nullable()->after('sexe');
            $table->text('competences')->nullable()->after('notes');
            $table->string('langues_parlees')->nullable()->after('competences');
            $table->boolean('vehicule_personnel')->default(false)->after('langues_parlees');
            $table->string('permis_conduire')->nullable()->after('vehicule_personnel');

            // Informations de contact d'urgence
            $table->string('contact_urgence_nom')->nullable()->after('permis_conduire');
            $table->string('contact_urgence_telephone')->nullable()->after('contact_urgence_nom');
            $table->string('contact_urgence_relation')->nullable()->after('contact_urgence_telephone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commerciaux', function (Blueprint $table) {
            $table->dropColumn([
                'prenom',
                'email',
                'telephone',
                'telephone_portable',
                'matricule',
                'date_embauche',
                'statut',
                'poste',
                'departement',
                'superviseur',
                'adresse',
                'ville',
                'pays',
                'zone_geographique',
                'commission_base',
                'commission_supplementaire',
                'objectif_mensuel',
                'objectif_annuel',
                'chiffre_affaires_actuel',
                'banque',
                'numero_compte',
                'code_banque',
                'numero_cni',
                'date_naissance',
                'lieu_naissance',
                'sexe',
                'notes',
                'competences',
                'langues_parlees',
                'vehicule_personnel',
                'permis_conduire',
                'contact_urgence_nom',
                'contact_urgence_telephone',
                'contact_urgence_relation'
            ]);
        });
    }
};
