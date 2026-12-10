<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Identité
            $table->string('raison_sociale', 255)->nullable()->after('nom');
            $table->string('sigle', 50)->nullable()->after('abrege');
            $table->string('forme_juridique', 50)->nullable()->after('type');
            $table->string('secteur_activite', 150)->nullable()->after('forme_juridique');
            $table->date('date_creation_entreprise')->nullable()->after('secteur_activite');
            $table->decimal('capital_social', 15, 2)->nullable()->after('date_creation_entreprise');
            $table->string('numero_contribuable', 50)->nullable()->after('nui');
            $table->string('num_cnps', 50)->nullable()->after('numero_contribuable');
            $table->string('statut_client', 30)->default('actif')->after('num_cnps');
            $table->string('langue', 10)->default('fr')->after('statut_client');
            $table->string('devise', 10)->default('XAF')->after('langue');
            $table->string('reference_externe', 100)->nullable()->after('devise');
            $table->string('compte_auxiliaire', 20)->nullable()->after('reference_externe');
            $table->text('notes_internes')->nullable()->after('compte_auxiliaire');

            // Coordonnées
            $table->string('pays', 100)->nullable()->after('ville_uuid');
            $table->string('region', 100)->nullable()->after('pays');
            $table->string('departement', 100)->nullable()->after('region');
            $table->string('quartier', 150)->nullable()->after('departement');
            $table->string('rue', 255)->nullable()->after('quartier');
            $table->string('code_postal', 20)->nullable()->after('rue');
            $table->string('telephone_2', 20)->nullable()->after('telephone');
            $table->string('whatsapp', 30)->nullable()->after('telephone_2');
            $table->string('fax', 20)->nullable()->after('whatsapp');
            $table->string('site_web', 255)->nullable()->after('email');
            $table->string('contact_fonction', 100)->nullable()->after('nom_contact');
            $table->string('contact_2_nom', 255)->nullable()->after('mail_contact');
            $table->string('contact_2_tel', 20)->nullable()->after('contact_2_nom');
            $table->string('contact_2_email', 255)->nullable()->after('contact_2_tel');
            $table->text('adresse_facturation')->nullable()->after('adresse_contact');
            $table->string('coordonnees_gps', 100)->nullable()->after('adresse_facturation');

            // Tarif
            $table->string('tarif_categorie', 50)->nullable()->after('is_export');
            $table->string('type_remise', 20)->default('pourcentage')->after('tarif_categorie');
            $table->decimal('remise_max', 5, 2)->nullable()->after('type_remise');
            $table->decimal('majoration', 5, 2)->nullable()->after('remise_max');
            $table->string('mode_paiement', 50)->nullable()->after('majoration');
            $table->string('devise_tarif', 10)->nullable()->after('mode_paiement');
            $table->string('incoterm', 20)->nullable()->after('devise_tarif');
            $table->decimal('minimum_commande', 15, 2)->default(0)->after('incoterm');
            $table->boolean('franco_de_port')->default(false)->after('minimum_commande');
            $table->string('grille_tarifaire', 100)->nullable()->after('franco_de_port');

            // Financier
            $table->decimal('solde_actuel', 15, 2)->default(0)->after('solde');
            $table->decimal('encours', 15, 2)->default(0)->after('solde_actuel');
            $table->decimal('credit_utilise', 15, 2)->default(0)->after('credit');
            $table->string('mode_reglement', 30)->default('credit')->after('credit_utilise');
            $table->string('conditions_paiement', 255)->nullable()->after('mode_reglement');
            $table->decimal('escompte_paiement', 5, 2)->nullable()->after('conditions_paiement');
            $table->decimal('penalite_retard', 5, 2)->nullable()->after('escompte_paiement');
            $table->string('banque', 100)->nullable()->after('penalite_retard');
            $table->string('rib', 50)->nullable()->after('banque');
            $table->string('iban', 50)->nullable()->after('rib');
            $table->string('numero_compte_bancaire', 50)->nullable()->after('iban');
            $table->string('statut_credit', 30)->default('autorise')->after('plafond_credit');
            $table->boolean('blocage_automatique')->default(false)->after('statut_credit');
            $table->boolean('assurance_credit')->default(false)->after('blocage_automatique');
            $table->string('organisme_assurance', 150)->nullable()->after('assurance_credit');
            $table->string('garantie', 255)->nullable()->after('organisme_assurance');
            $table->decimal('depot_garantie', 15, 2)->default(0)->after('garantie');
            $table->decimal('chiffre_affaires_annuel', 15, 2)->default(0)->after('depot_garantie');
            $table->date('date_derniere_transaction')->nullable()->after('chiffre_affaires_annuel');
            $table->date('date_derniere_relance')->nullable()->after('date_derniere_transaction');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'raison_sociale',
                'sigle',
                'forme_juridique',
                'secteur_activite',
                'date_creation_entreprise',
                'capital_social',
                'numero_contribuable',
                'num_cnps',
                'statut_client',
                'langue',
                'devise',
                'reference_externe',
                'compte_auxiliaire',
                'notes_internes',
                'pays',
                'region',
                'departement',
                'quartier',
                'rue',
                'code_postal',
                'telephone_2',
                'whatsapp',
                'fax',
                'site_web',
                'contact_fonction',
                'contact_2_nom',
                'contact_2_tel',
                'contact_2_email',
                'adresse_facturation',
                'coordonnees_gps',
                'tarif_categorie',
                'type_remise',
                'remise_max',
                'majoration',
                'mode_paiement',
                'devise_tarif',
                'incoterm',
                'minimum_commande',
                'franco_de_port',
                'grille_tarifaire',
                'solde_actuel',
                'encours',
                'credit_utilise',
                'mode_reglement',
                'conditions_paiement',
                'escompte_paiement',
                'penalite_retard',
                'banque',
                'rib',
                'iban',
                'numero_compte_bancaire',
                'statut_credit',
                'blocage_automatique',
                'assurance_credit',
                'organisme_assurance',
                'garantie',
                'depot_garantie',
                'chiffre_affaires_annuel',
                'date_derniere_transaction',
                'date_derniere_relance',
            ]);
        });
    }
};
