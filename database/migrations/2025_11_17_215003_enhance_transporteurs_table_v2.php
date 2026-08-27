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
        if (!Schema::hasTable('transporteurs')) {
            return;
        }

        Schema::table('transporteurs', function (Blueprint $table) {
            // Informations géographiques
            if (!Schema::hasColumn('transporteurs', 'ville')) {
                $table->string('ville')->nullable()->after('adresse');
            }
            if (!Schema::hasColumn('transporteurs', 'pays')) {
                $table->string('pays')->nullable()->after('ville');
            }
            if (!Schema::hasColumn('transporteurs', 'zone_geographique')) {
                $table->string('zone_geographique')->nullable()->after('pays');
            }
            if (!Schema::hasColumn('transporteurs', 'zone_couverture')) {
                $table->text('zone_couverture')->nullable()->after('zone_geographique');
            }

            // Informations sur les véhicules
            if (!Schema::hasColumn('transporteurs', 'type_vehicule')) {
                $table->string('type_vehicule')->nullable()->after('zone_couverture');
            }
            if (!Schema::hasColumn('transporteurs', 'capacite_charge')) {
                $table->decimal('capacite_charge', 10, 2)->default(0)->after('type_vehicule');
            }
            if (!Schema::hasColumn('transporteurs', 'immatriculation')) {
                $table->string('immatriculation')->nullable()->after('capacite_charge');
            }
            if (!Schema::hasColumn('transporteurs', 'marque_vehicule')) {
                $table->string('marque_vehicule')->nullable()->after('immatriculation');
            }
            if (!Schema::hasColumn('transporteurs', 'modele_vehicule')) {
                $table->string('modele_vehicule')->nullable()->after('marque_vehicule');
            }
            if (!Schema::hasColumn('transporteurs', 'annee_vehicule')) {
                $table->integer('annee_vehicule')->nullable()->after('modele_vehicule');
            }

            // Informations tarifaires
            if (!Schema::hasColumn('transporteurs', 'tarif_base')) {
                $table->decimal('tarif_base', 15, 2)->default(0)->after('annee_vehicule');
            }
            if (!Schema::hasColumn('transporteurs', 'tarif_km')) {
                $table->decimal('tarif_km', 10, 2)->default(0)->after('tarif_base');
            }
            if (!Schema::hasColumn('transporteurs', 'tarif_kg')) {
                $table->decimal('tarif_kg', 10, 2)->default(0)->after('tarif_km');
            }
            if (!Schema::hasColumn('transporteurs', 'conditions_tarifaires')) {
                $table->text('conditions_tarifaires')->nullable()->after('tarif_kg');
            }

            // Informations sur l'agrément
            if (!Schema::hasColumn('transporteurs', 'date_agrement')) {
                $table->date('date_agrement')->nullable()->after('numero_agrement');
            }
            if (!Schema::hasColumn('transporteurs', 'date_expiration_agrement')) {
                $table->date('date_expiration_agrement')->nullable()->after('date_agrement');
            }
            if (!Schema::hasColumn('transporteurs', 'autorite_agrement')) {
                $table->string('autorite_agrement')->nullable()->after('date_expiration_agrement');
            }
            if (!Schema::hasColumn('transporteurs', 'conditions_agrement')) {
                $table->text('conditions_agrement')->nullable()->after('autorite_agrement');
            }

            // Informations bancaires
            if (!Schema::hasColumn('transporteurs', 'banque')) {
                $table->string('banque')->nullable()->after('conditions_agrement');
            }
            if (!Schema::hasColumn('transporteurs', 'numero_compte')) {
                $table->string('numero_compte')->nullable()->after('banque');
            }
            if (!Schema::hasColumn('transporteurs', 'code_banque')) {
                $table->string('code_banque')->nullable()->after('numero_compte');
            }
            if (!Schema::hasColumn('transporteurs', 'titulaire_compte')) {
                $table->string('titulaire_compte')->nullable()->after('code_banque');
            }

            // Informations supplémentaires
            if (!Schema::hasColumn('transporteurs', 'notes')) {
                $table->text('notes')->nullable()->after('titulaire_compte');
            }
            if (!Schema::hasColumn('transporteurs', 'conditions_particulieres')) {
                $table->text('conditions_particulieres')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('transporteurs', 'assurance_vehicule')) {
                $table->string('assurance_vehicule')->nullable()->after('conditions_particulieres');
            }
            if (!Schema::hasColumn('transporteurs', 'date_expiration_assurance')) {
                $table->date('date_expiration_assurance')->nullable()->after('assurance_vehicule');
            }
            if (!Schema::hasColumn('transporteurs', 'permis_conduire')) {
                $table->string('permis_conduire')->nullable()->after('date_expiration_assurance');
            }
            if (!Schema::hasColumn('transporteurs', 'date_expiration_permis')) {
                $table->date('date_expiration_permis')->nullable()->after('permis_conduire');
            }

            // Informations de contact d'urgence
            if (!Schema::hasColumn('transporteurs', 'contact_urgence_nom')) {
                $table->string('contact_urgence_nom')->nullable()->after('date_expiration_permis');
            }
            if (!Schema::hasColumn('transporteurs', 'contact_urgence_telephone')) {
                $table->string('contact_urgence_telephone')->nullable()->after('contact_urgence_nom');
            }
            if (!Schema::hasColumn('transporteurs', 'contact_urgence_relation')) {
                $table->string('contact_urgence_relation')->nullable()->after('contact_urgence_telephone');
            }

            // Informations de performance
            if (!Schema::hasColumn('transporteurs', 'note_satisfaction')) {
                $table->integer('note_satisfaction')->default(0)->after('contact_urgence_relation');
            }
            if (!Schema::hasColumn('transporteurs', 'nombre_evaluations')) {
                $table->integer('nombre_evaluations')->default(0)->after('note_satisfaction');
            }
            if (!Schema::hasColumn('transporteurs', 'taux_ponctualite')) {
                $table->decimal('taux_ponctualite', 5, 2)->default(0)->after('nombre_evaluations');
            }
            if (!Schema::hasColumn('transporteurs', 'taux_reussite')) {
                $table->decimal('taux_reussite', 5, 2)->default(0)->after('taux_ponctualite');
            }

            // Informations de disponibilité
            if (!Schema::hasColumn('transporteurs', 'horaires_disponibilite')) {
                $table->json('horaires_disponibilite')->nullable()->after('taux_reussite');
            }
            if (!Schema::hasColumn('transporteurs', 'disponible_weekend')) {
                $table->boolean('disponible_weekend')->default(false)->after('horaires_disponibilite');
            }
            if (!Schema::hasColumn('transporteurs', 'disponible_jours_feries')) {
                $table->boolean('disponible_jours_feries')->default(false)->after('disponible_weekend');
            }
            if (!Schema::hasColumn('transporteurs', 'zones_exclues')) {
                $table->text('zones_exclues')->nullable()->after('disponible_jours_feries');
            }

            // Informations de suivi
            if (!Schema::hasColumn('transporteurs', 'derniere_activite')) {
                $table->timestamp('derniere_activite')->nullable()->after('zones_exclues');
            }
            if (!Schema::hasColumn('transporteurs', 'derniere_livraison')) {
                $table->string('derniere_livraison')->nullable()->after('derniere_activite');
            }
            if (!Schema::hasColumn('transporteurs', 'chiffre_affaires_total')) {
                $table->decimal('chiffre_affaires_total', 15, 2)->default(0)->after('derniere_livraison');
            }
            if (!Schema::hasColumn('transporteurs', 'nombre_livraisons_total')) {
                $table->integer('nombre_livraisons_total')->default(0)->after('chiffre_affaires_total');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('transporteurs')) {
            return;
        }

        Schema::table('transporteurs', function (Blueprint $table) {
            $table->dropColumn([
                'ville',
                'pays',
                'zone_geographique',
                'zone_couverture',
                'type_vehicule',
                'capacite_charge',
                'immatriculation',
                'marque_vehicule',
                'modele_vehicule',
                'annee_vehicule',
                'tarif_base',
                'tarif_km',
                'tarif_kg',
                'conditions_tarifaires',
                'date_agrement',
                'date_expiration_agrement',
                'autorite_agrement',
                'conditions_agrement',
                'banque',
                'numero_compte',
                'code_banque',
                'titulaire_compte',
                'notes',
                'conditions_particulieres',
                'assurance_vehicule',
                'date_expiration_assurance',
                'permis_conduire',
                'date_expiration_permis',
                'contact_urgence_nom',
                'contact_urgence_telephone',
                'contact_urgence_relation',
                'note_satisfaction',
                'nombre_evaluations',
                'taux_ponctualite',
                'taux_reussite',
                'horaires_disponibilite',
                'disponible_weekend',
                'disponible_jours_feries',
                'zones_exclues',
                'derniere_activite',
                'derniere_livraison',
                'chiffre_affaires_total',
                'nombre_livraisons_total'
            ]);
        });
    }
};
