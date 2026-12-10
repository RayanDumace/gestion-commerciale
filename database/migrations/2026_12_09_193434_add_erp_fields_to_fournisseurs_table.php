<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fournisseurs', function (Blueprint $table) {
            // Identité
            $table->string('raison_sociale', 255)->nullable()->after('nom');
            $table->string('sigle', 50)->nullable()->after('abrege');
            $table->string('forme_juridique', 50)->nullable()->after('sigle');
            $table->string('secteur_activite', 150)->nullable()->after('forme_juridique');
            $table->date('date_creation_entreprise')->nullable()->after('secteur_activite');
            $table->string('numero_contribuable', 50)->nullable()->after('nui');
            $table->string('siret', 30)->nullable()->after('numero_contribuable');
            $table->string('code_fournisseur', 50)->nullable()->after('code');
            $table->string('categorie_fournisseur', 50)->nullable()->after('rcc');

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
            $table->string('contact_fonction', 100)->nullable()->after('contact_nom');
            $table->string('contact_2_nom', 255)->nullable()->after('contact_fonction');
            $table->string('contact_2_tel', 20)->nullable()->after('contact_2_nom');
            $table->string('contact_2_email', 255)->nullable()->after('contact_2_tel');
            $table->text('adresse_facturation')->nullable()->after('adresse');

            // Financier
            $table->string('compte_collectif', 20)->nullable()->after('bp');
            $table->string('compte_collectif_libelle', 255)->nullable()->after('compte_collectif');
            $table->string('mode_paiement', 50)->nullable()->after('compte_collectif_libelle');
            $table->decimal('escompte_paiement', 5, 2)->nullable()->after('conditions_paiement');
            $table->decimal('penalite_retard', 5, 2)->nullable()->after('escompte_paiement');
            $table->string('banque', 100)->nullable()->after('penalite_retard');
            $table->string('rib', 50)->nullable()->after('banque');
            $table->string('iban', 50)->nullable()->after('rib');
            $table->string('numero_compte_bancaire', 50)->nullable()->after('iban');
            $table->string('statut_credit', 30)->default('autorise')->after('plafond_credit');
            $table->boolean('blocage_automatique')->default(false)->after('statut_credit');
            $table->decimal('minimum_commande', 15, 2)->default(0)->after('blocage_automatique');
        });
    }

    public function down(): void
    {
        Schema::table('fournisseurs', function (Blueprint $table) {
            $table->dropColumn([
                'raison_sociale',
                'sigle',
                'forme_juridique',
                'secteur_activite',
                'date_creation_entreprise',
                'numero_contribuable',
                'siret',
                'code_fournisseur',
                'categorie_fournisseur',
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
                'compte_collectif',
                'compte_collectif_libelle',
                'mode_paiement',
                'escompte_paiement',
                'penalite_retard',
                'banque',
                'rib',
                'iban',
                'numero_compte_bancaire',
                'statut_credit',
                'blocage_automatique',
                'minimum_commande',
            ]);
        });
    }
};
