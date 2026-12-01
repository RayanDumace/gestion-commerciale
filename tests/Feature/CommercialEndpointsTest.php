<?php

use App\Models\Agence;
use App\Models\User;
use App\Services\ConditionnementResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');

    app()->instance(ConditionnementResolver::class, tap(Mockery::mock(ConditionnementResolver::class), function ($resolver): void {
        $resolver->shouldReceive('forArticle')->andReturn([
            'conditionnement' => 'Carton-12',
            'libelle' => 'Bouteille',
            'multiplicateur' => 12.0,
        ]);
    }));

    creerSchemaCommercialEndpoints();

    foreach ([
        \App\Models\Avoir::class,
        \App\Models\BonCommande::class,
        \App\Models\Client::class,
        \App\Models\Facture::class,
        \App\Models\FactureVenteDirect::class,
        \App\Models\Paiement::class,
        \App\Models\Proforma::class,
        \App\Models\SuiviCreance::class,
    ] as $modelClass) {
        $modelClass::flushUuidForeignKeyColumnCache();
    }
});

function creerSchemaCommercialEndpoints(): void
{
    $tables = [
        'activity_logs', 'bordereaux_livraison', 'ligne_bon_commande', 'bons_commande',
        'lignes_avoirs', 'avoirs', 'ligne_proformas', 'proformas',
        'ligne_facture_vente_directs', 'paiements', 'facture_vente_directs', 'factures',
        'articles', 'categorie_articles', 'clients', 'taux_tvas', 'taux_precomptes',
        'commerciaux', 'vendeurs', 'remises', 'motifs_remise', 'modes_paiement',
        'user_roles', 'roles', 'users', 'agences', 'parametre_societes',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('action');
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->string('resource')->nullable();
        $table->text('description')->nullable();
        $table->json('properties')->nullable();
        $table->string('ip_address')->nullable();
        $table->string('user_agent')->nullable();
        $table->string('route')->nullable();
        $table->string('method')->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->timestamps();
    });

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->string('nom')->nullable();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->boolean('is_active')->nullable();
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('identifiant');
        $table->string('libelle');
        $table->string('ville')->nullable();
        $table->string('localisation')->nullable();
        $table->string('depot')->nullable();
        $table->string('tel_1')->nullable();
        $table->string('responsable')->nullable();
        $table->string('type_agence')->default('agence');
        $table->string('statut')->default('active');
        $table->boolean('systeme_securite')->default(false);
        $table->boolean('camera_surveillance')->default(false);
        $table->boolean('garde_securite')->default(false);
        $table->boolean('zone_livraison')->default(true);
        $table->boolean('is_active')->nullable();
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->string('role')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('guard_name')->nullable();
        $table->timestamps();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('assigned_by')->nullable();
        $table->timestamp('assigned_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->boolean('is_active')->default(true);
        $table->text('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('taux_tvas', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('libelle')->nullable();
        $table->decimal('taux_tva', 8, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('taux_precomptes', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('libelle')->nullable();
        $table->decimal('taux_precompte', 8, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->decimal('remise', 8, 2)->default(0);
        $table->decimal('solde', 12, 2)->default(0);
        $table->decimal('credit', 12, 2)->default(0);
        $table->decimal('plafond_credit', 12, 2)->default(0);
        $table->integer('delai_echeance')->default(0);
        $table->boolean('is_export')->default(false);
        $table->unsignedBigInteger('taux_tva_id')->nullable();
        $table->unsignedBigInteger('taux_precompte_id')->nullable();
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->string('email')->nullable();
        $table->string('telephone')->nullable();
        $table->string('telephone_portable')->nullable();
        $table->string('matricule')->nullable();
        $table->string('statut')->nullable();
        $table->string('sexe')->nullable();
        $table->date('date_embauche')->nullable();
        $table->decimal('objectif_mensuel', 12, 2)->default(0);
        $table->decimal('chiffre_affaires_actuel', 12, 2)->default(0);
        $table->decimal('commission_base', 8, 2)->default(0);
        $table->decimal('commission_supplementaire', 8, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('vendeurs', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->string('email')->nullable();
        $table->string('telephone')->nullable();
        $table->string('telephone_portable')->nullable();
        $table->string('matricule')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->string('statut')->nullable();
        $table->boolean('actif')->default(true);
        $table->date('date_embauche')->nullable();
        $table->decimal('objectif_mensuel', 12, 2)->default(0);
        $table->decimal('chiffre_affaires_actuel', 12, 2)->default(0);
        $table->decimal('commission_base', 8, 2)->default(0);
        $table->decimal('commission_supplementaire', 8, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('remises', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('libelle')->nullable();
        $table->decimal('taux_remise', 8, 2)->default(0);
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('motifs_remise', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('libelle')->nullable();
        $table->string('icone')->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('modes_paiement', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('libelle')->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('categorie_articles', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->unique();
        $table->string('libelle')->nullable();
        $table->string('conditionnement')->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->unique();
        $table->string('nom');
        $table->unsignedBigInteger('categorie_id')->nullable();
        $table->string('unite')->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('prix_vente_ht', 12, 2)->nullable();
        $table->boolean('actif')->default(true);
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('code_facture')->nullable();
        $table->date('date_facture')->nullable();
        $table->decimal('total_ttc', 14, 2)->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->timestamps();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('type_facture')->nullable();
        $table->string('type_document')->nullable();
        $table->string('reference_externe')->nullable();
        $table->string('code_facture')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->text('client_detail')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->unsignedBigInteger('vendeur_id')->nullable();
        $table->unsignedBigInteger('mode_paiement_id')->nullable();
        $table->string('acheteur')->nullable();
        $table->string('vendeur')->nullable();
        $table->decimal('remise', 8, 2)->nullable();
        $table->unsignedBigInteger('remise_id')->nullable();
        $table->unsignedBigInteger('motif_remise_id')->nullable();
        $table->text('justification_remise')->nullable();
        $table->decimal('escompte', 8, 2)->nullable();
        $table->decimal('tva', 8, 2)->nullable();
        $table->decimal('precompte', 8, 2)->nullable();
        $table->decimal('acompte', 14, 2)->nullable();
        $table->string('mode_paiement')->nullable();
        $table->decimal('total_ht', 14, 2)->nullable();
        $table->decimal('montant_ht', 14, 2)->nullable();
        $table->decimal('montant_tva', 14, 2)->nullable();
        $table->decimal('montant_precompte', 14, 2)->nullable();
        $table->decimal('montant_ttc', 14, 2)->nullable();
        $table->decimal('total_ttc', 14, 2)->nullable();
        $table->date('date_facture')->nullable();
        $table->date('date_echeance')->nullable();
        $table->text('commentaire')->nullable();
        $table->text('commentaire_impression')->nullable();
        $table->text('conditions_paiement')->nullable();
        $table->unsignedBigInteger('source_bordereau_id')->nullable();
        $table->string('statut')->nullable();
        $table->string('converti')->nullable();
        $table->text('motif_annulation')->nullable();
        $table->timestamp('date_annulation')->nullable();
        $table->unsignedBigInteger('annule_par')->nullable();
        $table->unsignedBigInteger('confirme_par')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
        $table->date('date_paiement')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_vente_direct_id');
        $table->unsignedBigInteger('article_id')->nullable();
        $table->string('nom')->nullable();
        $table->decimal('quantite', 12, 2)->default(0);
        $table->decimal('prix_vente_ht', 14, 2)->default(0);
        $table->string('prix_pour')->nullable();
        $table->decimal('multiplicateur', 12, 4)->nullable();
        $table->decimal('remise', 8, 2)->nullable();
        $table->decimal('tva', 8, 2)->nullable();
        $table->decimal('total_ligne_ht', 14, 2)->nullable();
        $table->decimal('total_ligne_ttc', 14, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('code_proforma')->nullable();
        $table->string('reference_externe')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->text('client_detail')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('acheteur')->nullable();
        $table->unsignedBigInteger('vendeur_id')->nullable();
        $table->string('vendeur')->nullable();
        $table->string('mode_paiement')->nullable();
        $table->unsignedBigInteger('mode_paiement_id')->nullable();
        $table->decimal('remise', 8, 2)->nullable();
        $table->unsignedBigInteger('remise_id')->nullable();
        $table->unsignedBigInteger('motif_remise_id')->nullable();
        $table->text('justification_remise')->nullable();
        $table->decimal('escompte', 8, 2)->nullable();
        $table->decimal('tva', 8, 2)->nullable();
        $table->decimal('precompte', 8, 2)->nullable();
        $table->decimal('acompte', 14, 2)->nullable();
        $table->decimal('total_ht', 14, 2)->nullable();
        $table->decimal('montant_ht', 14, 2)->nullable();
        $table->decimal('montant_tva', 14, 2)->nullable();
        $table->decimal('montant_precompte', 14, 2)->nullable();
        $table->decimal('montant_ttc', 14, 2)->nullable();
        $table->decimal('total_ttc', 14, 2)->nullable();
        $table->date('date_proforma')->nullable();
        $table->date('date_validite')->nullable();
        $table->text('commentaire')->nullable();
        $table->text('commentaire_impression')->nullable();
        $table->text('conditions_paiement')->nullable();
        $table->boolean('converti')->default(false);
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->string('statut')->nullable();
        $table->unsignedBigInteger('confirme_par')->nullable();
        $table->timestamp('date_confirmation')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('annule_par')->nullable();
        $table->text('motif_annulation')->nullable();
        $table->timestamp('date_annulation')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_proformas', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('proforma_id');
        $table->unsignedBigInteger('article_id')->nullable();
        $table->string('nom')->nullable();
        $table->text('description')->nullable();
        $table->decimal('quantite', 12, 2)->default(0);
        $table->string('unite')->nullable();
        $table->string('type_unite')->nullable();
        $table->decimal('multiplicateur', 12, 4)->nullable();
        $table->decimal('prix_vente_ht', 14, 2)->default(0);
        $table->decimal('remise', 8, 2)->nullable();
        $table->decimal('taux_tva', 8, 2)->nullable();
        $table->decimal('total_ligne_ht', 14, 2)->nullable();
        $table->decimal('total_ligne_ttc', 14, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->string('code_avoir')->nullable();
        $table->date('date_avoir')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('facture_reference')->nullable();
        $table->string('facture_type')->nullable();
        $table->string('motif')->nullable();
        $table->text('commentaire_impression')->nullable();
        $table->string('motif_specifique')->nullable();
        $table->decimal('montant_ht', 14, 2)->nullable();
        $table->decimal('montant_tva', 14, 2)->nullable();
        $table->decimal('montant_precompte', 14, 2)->nullable();
        $table->decimal('montant_ttc', 14, 2)->nullable();
        $table->decimal('montant_avoir_direct', 14, 2)->nullable();
        $table->json('donnees_motif')->nullable();
        $table->text('observations')->nullable();
        $table->string('statut')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->text('motif_annulation')->nullable();
        $table->timestamp('date_annulation')->nullable();
        $table->unsignedBigInteger('annule_par')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_avoirs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('avoir_id');
        $table->unsignedBigInteger('article_id')->nullable();
        $table->decimal('quantite_avoir', 12, 2)->default(0);
        $table->string('type_saisie_retour')->nullable();
        $table->decimal('multiplicateur_retour', 12, 4)->default(1);
        $table->decimal('prix_unitaire', 14, 2)->nullable();
        $table->decimal('montant_ht', 14, 2)->nullable();
        $table->string('conditionnement')->nullable();
        $table->string('conditionnement_libelle')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('code_bon_commande')->nullable();
        $table->string('reference_externe')->nullable();
        $table->unsignedBigInteger('proforma_id')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->text('client_detail')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('acheteur')->nullable();
        $table->unsignedBigInteger('vendeur_id')->nullable();
        $table->string('vendeur')->nullable();
        $table->string('mode_paiement')->nullable();
        $table->unsignedBigInteger('mode_paiement_id')->nullable();
        $table->decimal('remise', 8, 2)->nullable();
        $table->decimal('escompte', 8, 2)->nullable();
        $table->decimal('tva', 8, 2)->nullable();
        $table->decimal('precompte', 8, 2)->nullable();
        $table->decimal('acompte', 14, 2)->nullable();
        $table->decimal('total_ht', 14, 2)->nullable();
        $table->decimal('montant_ht', 14, 2)->nullable();
        $table->decimal('montant_tva', 14, 2)->nullable();
        $table->decimal('montant_precompte', 14, 2)->nullable();
        $table->decimal('montant_ttc', 14, 2)->nullable();
        $table->decimal('total_ttc', 14, 2)->nullable();
        $table->date('date_bon_commande')->nullable();
        $table->date('date_livraison_souhaitee')->nullable();
        $table->text('commentaire')->nullable();
        $table->text('commentaire_impression')->nullable();
        $table->text('conditions_paiement')->nullable();
        $table->boolean('converti')->default(false);
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamp('date_confirmation')->nullable();
        $table->text('motif_annulation')->nullable();
        $table->timestamp('date_annulation')->nullable();
        $table->unsignedBigInteger('annule_par')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('confirme_par')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_bon_commande', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('bon_commande_id');
        $table->unsignedBigInteger('article_id')->nullable();
        $table->decimal('quantite', 12, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('bordereaux_livraison', function (Blueprint $table): void {
        $table->id();
        $table->string('numero_bordereau')->nullable();
        $table->date('date_bordereau')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->date('date_livraison_prevue')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });
}

function creerUtilisateurCommercialEndpoints(): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Utilisateur Commercial',
        'email' => 'commercial-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

function creerAgenceCommercialEndpoints(string $libelle, string $statut = 'active'): Agence
{
    return Agence::query()->forceCreate([
        'identifiant' => strtoupper(substr(uniqid(), -6)),
        'libelle' => $libelle,
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => $libelle,
        'tel_1' => '600000000',
        'responsable' => 'Responsable test',
        'type_agence' => 'agence',
        'statut' => $statut,
        'is_active' => true,
    ]);
}

function creerClientCommercialEndpoints(string $nom): int
{
    return DB::table('clients')->insertGetId([
        'code' => 'CLI-'.strtoupper(uniqid()),
        'nom' => $nom,
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);
}

/**
 * @return array<string, mixed>
 */
function donneesFactureCommercialEndpoints(int $clientId, int $agenceId, string $code, string $statut, string $createdAt): array
{
    $estValidee = $statut === 'validee';

    return [
        'type_facture' => 'facture',
        'type_document' => 'facture',
        'reference_externe' => null,
        'code_facture' => $code,
        'client_id' => $clientId,
        'agence_id' => $agenceId,
        'client_detail' => 'Client de test',
        'acheteur' => 'Acheteur test',
        'vendeur' => 'Vendeur test',
        'remise' => 0,
        'remise_id' => null,
        'motif_remise_id' => null,
        'justification_remise' => null,
        'escompte' => 0,
        'tva' => 18,
        'precompte' => 0,
        'acompte' => 0,
        'mode_paiement' => 'Espèces',
        'total_ht' => $estValidee ? 1000 : 500,
        'montant_ht' => $estValidee ? 1000 : 500,
        'montant_tva' => $estValidee ? 180 : 90,
        'montant_precompte' => 0,
        'montant_ttc' => $estValidee ? 1180 : 590,
        'total_ttc' => $estValidee ? 1180 : 590,
        'date_facture' => substr($createdAt, 0, 10),
        'statut' => $statut,
        'converti' => 'non',
        'created_by' => null,
        'valide_par' => null,
        'annule_par' => null,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ];
}

it('renvoie des listes compactes pour les sélecteurs de vente', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agence = creerAgenceCommercialEndpoints('Agence compacte');

    $tauxTvaId = DB::table('taux_tvas')->insertGetId([
        'code' => 'TVA-19',
        'libelle' => 'TVA 19,25 %',
        'taux_tva' => 19.25,
        'actif' => true,
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    $tauxPrecompteId = DB::table('taux_precomptes')->insertGetId([
        'code' => 'PRE-1',
        'libelle' => 'Précompte 1 %',
        'taux_precompte' => 1,
        'actif' => true,
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    $clientId = DB::table('clients')->insertGetId([
        'code' => 'CLI-COMPACT',
        'nom' => 'Client compact',
        'taux_tva_id' => $tauxTvaId,
        'taux_precompte_id' => $tauxPrecompteId,
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    DB::table('commerciaux')->insert([
        'code' => 'COM-COMPACT',
        'nom' => 'Commercial',
        'prenom' => 'Compact',
        'email' => 'commercial.compact@example.com',
        'statut' => 'actif',
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    DB::table('vendeurs')->insert([
        'code' => 'VEN-COMPACT',
        'nom' => 'Vendeur',
        'prenom' => 'Compact',
        'email' => 'vendeur.compact@example.com',
        'agence_id' => $agence->id,
        'statut' => 'actif',
        'actif' => true,
        'created_at' => '2026-01-01 00:00:00',
        'updated_at' => '2026-01-01 00:00:00',
    ]);

    $clients = $this->actingAs($utilisateur)->getJson('/clients?compact=1');
    $clients->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $clientId)
        ->assertJsonPath('0.nom', 'Client compact')
        ->assertJsonPath('0.taux_tva.taux_tva', '19.25')
        ->assertJsonPath('0.taux_precompte.taux_precompte', '1.00');

    expect($clients->json('0'))
        ->toHaveKeys(['id', 'code', 'nom', 'taux_tva', 'taux_precompte'])
        ->not->toHaveKey('adresse');

    $commerciaux = $this->actingAs($utilisateur)->getJson('/commerciaux?all=true&compact=1');
    $commerciaux->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.nom', 'Commercial')
        ->assertJsonPath('0.email', 'commercial.compact@example.com');

    $vendeurs = $this->actingAs($utilisateur)->getJson('/vendeurs?all=true&compact=1');
    $vendeurs->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.nom', 'Vendeur')
        ->assertJsonPath('0.agence_id', $agence->id)
        ->assertJsonPath('0.agence.libelle', 'Agence compacte');
});

it('pagine les factures, renvoie des statistiques agrégées et exclut les agences en construction', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agenceA = creerAgenceCommercialEndpoints('Agence factures A');
    $agenceB = creerAgenceCommercialEndpoints('Agence factures B');
    $agenceConstruction = creerAgenceCommercialEndpoints('Agence en construction', 'en_construction');
    $client = creerClientCommercialEndpoints('Client factures');

    $statuts = ['validee', 'validee', 'validee', 'validee', 'validee', 'validee', 'validee', 'brouillon', 'brouillon', 'en_attente', 'en_attente', 'annulee'];

    foreach ($statuts as $index => $statut) {
        $date = sprintf('2026-01-%02d 08:00:00', $index + 1);

        DB::table('facture_vente_directs')->insert(donneesFactureCommercialEndpoints(
            $client,
            $index % 4 === 0 ? $agenceB->id : $agenceA->id,
            'FV-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
            $statut,
            $date,
        ));
    }

    DB::table('facture_vente_directs')->insert(donneesFactureCommercialEndpoints(
        $client,
        $agenceConstruction->id,
        'FV-CONSTRUCTION',
        'validee',
        '2026-02-01 08:00:00',
    ));

    $reponse = $this->actingAs($utilisateur)->getJson('/factures?per_page=10');

    $reponse->assertOk();

    $payload = $reponse->json();

    expect($payload)->toHaveKeys(['data', 'meta', 'stats'])
        ->and($payload['meta']['per_page'])->toBe(10)
        ->and($payload['meta']['current_page'])->toBe(1)
        ->and($payload['meta']['last_page'])->toBe(2)
        ->and($payload['meta']['total'])->toBe(12)
        ->and($payload['data'])->toHaveCount(10)
        ->and($payload['stats']['total'])->toBe(12)
        ->and($payload['stats']['validees'])->toBe(7)
        ->and($payload['stats']['brouillons'])->toBe(2)
        ->and($payload['stats']['en_attente'])->toBe(2)
        ->and($payload['stats']['annulees'])->toBe(1)
        ->and($payload['stats']['total_ht'])->toEqual(7000.0)
        ->and($payload['stats']['total_tva'])->toEqual(1260.0)
        ->and($payload['stats']['montant_total'])->toEqual(8260.0)
        ->and($payload['data'][0])->not->toHaveKey('lignes');

    $codes = collect($payload['data'])->pluck('code_facture')->all();

    expect($codes)->not->toContain('FV-CONSTRUCTION')
        ->and(collect($payload['data'])->every(fn (array $facture): bool => ! array_key_exists('lignes', $facture)))->toBeTrue();

    $deuxiemePage = $this->actingAs($utilisateur)->getJson('/factures?per_page=10&page=2');

    $deuxiemePage->assertOk();
    expect($deuxiemePage->json('data'))->toHaveCount(2)
        ->and($deuxiemePage->json('meta.current_page'))->toBe(2);
});

it('renvoie le détail complet d\'une facture pour la consultation et la modification', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agence = creerAgenceCommercialEndpoints('Agence détail facture');
    $client = creerClientCommercialEndpoints('Client détail facture');

    $factureId = DB::table('facture_vente_directs')->insertGetId(donneesFactureCommercialEndpoints(
        $client,
        $agence->id,
        'FV-DETAIL',
        'brouillon',
        '2026-03-01 10:00:00',
    ));

    $articleId = DB::table('articles')->insertGetId([
        'code' => 'ART-DETAIL',
        'nom' => 'Article détail',
        'unite' => 'pièce',
        'actif' => true,
        'created_at' => '2026-03-01 10:00:00',
        'updated_at' => '2026-03-01 10:00:00',
    ]);

    DB::table('ligne_facture_vente_directs')->insert([
        'facture_vente_direct_id' => $factureId,
        'article_id' => $articleId,
        'nom' => 'Article détail',
        'quantite' => 2,
        'prix_vente_ht' => 500,
        'prix_pour' => 'piece',
        'multiplicateur' => 1,
        'remise' => 0,
        'tva' => 18,
        'total_ligne_ht' => 1000,
        'total_ligne_ttc' => 1180,
        'created_at' => '2026-03-01 10:00:00',
        'updated_at' => '2026-03-01 10:00:00',
    ]);

    $reponse = $this->actingAs($utilisateur)->getJson('/factures/'.$factureId);

    $reponse->assertOk();

    $facture = $reponse->json();

    expect($facture['code_facture'])->toBe('FV-DETAIL')
        ->and($facture['client_detail'])->toBe('Client de test')
        ->and($facture)->toHaveKeys([
            'remise_id', 'motif_remise_id', 'justification_remise', 'remise_selectionnee',
            'motif_remise', 'mode_paiement_detail', 'created_at', 'updated_at',
            'lignes', 'articles', 'reste_a_payer', 'total_paye', 'nombre_paiements',
        ])
        ->and($facture['lignes'])->toHaveCount(1)
        ->and($facture['lignes'][0]['nom'])->toBe('Article détail')
        ->and($facture['lignes'][0]['article']['conditionnement_nom'])->toBe('Carton-12');
});

it('pagine les proformas sans leurs lignes et charge le détail à la demande', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agence = creerAgenceCommercialEndpoints('Agence proformas');
    $agenceConstruction = creerAgenceCommercialEndpoints('Agence proformas construction', 'en_construction');
    $client = creerClientCommercialEndpoints('Client proformas');

    foreach (range(1, 16) as $index) {
        DB::table('proformas')->insert([
            'code_proforma' => 'PR-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'client_id' => $client,
            'agence_id' => $agence->id,
            'statut' => 'en_attente',
            'converti' => false,
            'total_ht' => 1000,
            'montant_ht' => 1000,
            'montant_tva' => 180,
            'montant_precompte' => 0,
            'montant_ttc' => 1180,
            'total_ttc' => 1180,
            'date_proforma' => '2026-01-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'created_by' => null,
            'created_at' => sprintf('2026-01-%02d 08:00:00', $index),
            'updated_at' => sprintf('2026-01-%02d 08:00:00', $index),
        ]);
    }

    DB::table('proformas')->insert([
        'code_proforma' => 'PR-CONSTRUCTION',
        'client_id' => $client,
        'agence_id' => $agenceConstruction->id,
        'statut' => 'en_attente',
        'converti' => false,
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'montant_ttc' => 1180,
        'total_ttc' => 1180,
        'date_proforma' => '2026-02-01',
        'created_at' => '2026-02-01 08:00:00',
        'updated_at' => '2026-02-01 08:00:00',
    ]);

    $proformaId = DB::table('proformas')->where('code_proforma', 'PR-001')->value('id');

    DB::table('ligne_proformas')->insert([
        'proforma_id' => $proformaId,
        'article_id' => null,
        'nom' => 'Article proforma',
        'quantite' => 3,
        'unite' => 'pièce',
        'type_unite' => 'piece',
        'multiplicateur' => 1,
        'prix_vente_ht' => 500,
        'remise' => 0,
        'taux_tva' => 18,
        'total_ligne_ht' => 1500,
        'total_ligne_ttc' => 1770,
        'created_at' => '2026-01-01 08:00:00',
        'updated_at' => '2026-01-01 08:00:00',
    ]);

    $reponse = $this->actingAs($utilisateur)->getJson('/api/proformas/consultation');

    $reponse->assertOk();

    $payload = $reponse->json();

    expect($payload['data'])->toHaveCount(15)
        ->and($payload['pagination']['total'])->toBe(16)
        ->and($payload['pagination']['per_page'])->toBe(15)
        ->and($payload['pagination']['last_page'])->toBe(2)
        ->and(collect($payload['data'])->pluck('code_proforma'))->not->toContain('PR-CONSTRUCTION')
        ->and(collect($payload['data'])->every(fn (array $proforma): bool => ! array_key_exists('lignes', $proforma)))->toBeTrue();

    $detail = $this->actingAs($utilisateur)->getJson('/api/proformas/'.$proformaId.'/details');

    $detail->assertOk();

    expect($detail->json('code_proforma'))->toBe('PR-001')
        ->and($detail->json('lignes'))->toHaveCount(1)
        ->and($detail->json('lignes.0.nom'))->toBe('Article proforma');

    $recherche = $this->actingAs($utilisateur)->getJson('/api/proformas/consultation?code_facture=PR-00&per_page=20');

    $recherche->assertOk();

    expect($recherche->json('data'))->toHaveCount(9)
        ->and(collect($recherche->json('data'))->pluck('code_proforma')->every(fn (string $code): bool => str_contains($code, 'PR-00')))->toBeTrue();
});

it('filtre les proformas par agence pour un superviseur', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agenceA = creerAgenceCommercialEndpoints('Agence proformas filtre A');
    $agenceB = creerAgenceCommercialEndpoints('Agence proformas filtre B');
    $client = creerClientCommercialEndpoints('Client filtre proformas');

    foreach (range(1, 2) as $index) {
        DB::table('proformas')->insert([
            'code_proforma' => 'PRF-'.$index,
            'client_id' => $client,
            'agence_id' => $agenceA->id,
            'statut' => 'en_attente',
            'converti' => false,
            'total_ht' => 1000,
            'montant_ht' => 1000,
            'montant_ttc' => 1180,
            'total_ttc' => 1180,
            'date_proforma' => '2026-03-0'.$index,
            'created_at' => '2026-03-0'.$index.' 08:00:00',
            'updated_at' => '2026-03-0'.$index.' 08:00:00',
        ]);
    }

    DB::table('proformas')->insert([
        'code_proforma' => 'PRF-B',
        'client_id' => $client,
        'agence_id' => $agenceB->id,
        'statut' => 'en_attente',
        'converti' => false,
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'montant_ttc' => 1180,
        'total_ttc' => 1180,
        'date_proforma' => '2026-03-03',
        'created_at' => '2026-03-03 08:00:00',
        'updated_at' => '2026-03-03 08:00:00',
    ]);

    $parId = $this->actingAs($utilisateur)->getJson('/api/proformas/consultation?per_page=1&agence_id='.$agenceA->id)
        ->assertOk()
        ->assertJsonPath('pagination.total', 2)
        ->assertJsonPath('pagination.last_page', 2)
        ->assertJsonCount(1, 'data');

    expect(collect($parId->json('data'))->pluck('code_proforma'))->not->toContain('PRF-B');
});

it('renvoie les avoirs sans lignes et exclut les factures des agences en construction', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agence = creerAgenceCommercialEndpoints('Agence avoirs');
    $agenceConstruction = creerAgenceCommercialEndpoints('Agence avoirs construction', 'en_construction');
    $client = creerClientCommercialEndpoints('Client avoirs');

    $factureActive = DB::table('facture_vente_directs')->insertGetId(donneesFactureCommercialEndpoints(
        $client,
        $agence->id,
        'FV-AVOIR-1',
        'validee',
        '2026-01-01 08:00:00',
    ));

    $factureConstruction = DB::table('facture_vente_directs')->insertGetId(donneesFactureCommercialEndpoints(
        $client,
        $agenceConstruction->id,
        'FV-AVOIR-CONSTRUCTION',
        'validee',
        '2026-01-02 08:00:00',
    ));

    foreach ([['AV-001', $factureActive], ['AV-002', $factureActive], ['AV-003', $factureActive]] as $index => [$code, $factureId]) {
        DB::table('avoirs')->insert([
            'code_avoir' => $code,
            'date_avoir' => '2026-01-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
            'client_id' => $client,
            'facture_reference' => $factureId,
            'facture_type' => 'facture_vente_direct',
            'motif' => 'Retour marchandise',
            'montant_ht' => 500,
            'montant_tva' => 90,
            'montant_precompte' => 0,
            'montant_ttc' => 590,
            'statut' => 'valide',
            'created_at' => sprintf('2026-01-%02d 09:00:00', $index + 1),
            'updated_at' => sprintf('2026-01-%02d 09:00:00', $index + 1),
        ]);
    }

    DB::table('avoirs')->insert([
        'code_avoir' => 'AV-CONSTRUCTION',
        'date_avoir' => '2026-02-01',
        'client_id' => $client,
        'facture_reference' => $factureConstruction,
        'facture_type' => 'facture_vente_direct',
        'motif' => 'Retour marchandise',
        'montant_ht' => 500,
        'montant_tva' => 90,
        'montant_ttc' => 590,
        'statut' => 'valide',
        'created_at' => '2026-02-01 09:00:00',
        'updated_at' => '2026-02-01 09:00:00',
    ]);

    $reponse = $this->actingAs($utilisateur)->getJson('/avoirs?per_page=2');

    $reponse->assertOk();

    $payload = $reponse->json();

    expect($payload['data'])->toHaveCount(2)
        ->and($payload['pagination']['total'])->toBe(3)
        ->and($payload['pagination']['last_page'])->toBe(2)
        ->and($payload['data'][0])->not->toHaveKey('lignes')
        ->and($payload['data'][0]['facture_reference'])->toBe('FV-AVOIR-1')
        ->and(collect($payload['data'])->pluck('code_avoir'))->not->toContain('AV-CONSTRUCTION')
        ->and(collect($payload['data'])->every(fn (array $avoir): bool => ! array_key_exists('lignes', $avoir)))->toBeTrue();
});

it('filtre les avoirs par recherche et renvoie des statistiques agrégées', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agence = creerAgenceCommercialEndpoints('Agence stats avoirs');
    $client = creerClientCommercialEndpoints('Client recherche avoir');

    $factureId = DB::table('facture_vente_directs')->insertGetId(donneesFactureCommercialEndpoints(
        $client,
        $agence->id,
        'FV-AVOIR-RECHERCHE',
        'validee',
        '2026-01-01 08:00:00',
    ));

    foreach ([['AV-RECH-1', 'valide', 590], ['AV-RECH-2', 'en_attente', 1180]] as $index => [$code, $statut, $ttc]) {
        DB::table('avoirs')->insert([
            'code_avoir' => $code,
            'date_avoir' => '2026-01-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
            'client_id' => $client,
            'facture_reference' => $factureId,
            'facture_type' => 'facture_vente_direct',
            'motif' => 'retour_article',
            'montant_ht' => 500,
            'montant_tva' => 90,
            'montant_precompte' => 0,
            'montant_ttc' => $ttc,
            'statut' => $statut,
            'created_at' => sprintf('2026-01-%02d 09:00:00', $index + 1),
            'updated_at' => sprintf('2026-01-%02d 09:00:00', $index + 1),
        ]);
    }

    $recherche = $this->actingAs($utilisateur)->getJson('/avoirs?recherche=AV-RECH-2');

    $recherche->assertOk();

    expect(collect($recherche->json('data'))->pluck('code_avoir')->all())->toBe(['AV-RECH-2']);

    $stats = $this->actingAs($utilisateur)->getJson('/avoirs/statistiques');

    $stats->assertOk();

    $payload = $stats->json();

    expect($payload['totalAvoirs'])->toBe(2)
        ->and($payload['total_avoirs'])->toBe(2)
        ->and($payload['valides'])->toBe(1)
        ->and($payload['enAttente'])->toBe(1)
        ->and((float) $payload['montantTTC'])->toBe(1770.0);
});

it('pagine les bons de commande sans lignes et expose le statut de livraison', function (): void {
    $utilisateur = creerUtilisateurCommercialEndpoints();
    $agence = creerAgenceCommercialEndpoints('Agence bons de commande');
    $agenceConstruction = creerAgenceCommercialEndpoints('Agence BC construction', 'en_construction');
    $client = creerClientCommercialEndpoints('Client bons de commande');

    $base = [
        'client_id' => $client,
        'agence_id' => $agence->id,
        'statut' => 'confirme',
        'converti' => false,
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'montant_tva' => 180,
        'montant_precompte' => 0,
        'montant_ttc' => 1180,
        'total_ttc' => 1180,
        'date_bon_commande' => '2026-01-01',
    ];

    $bcLivre = DB::table('bons_commande')->insertGetId($base + [
        'code_bon_commande' => 'BC-LIVRE',
        'reference_externe' => 'REF-LIVRE',
        'created_at' => '2026-01-03 08:00:00',
        'updated_at' => '2026-01-03 08:00:00',
    ]);

    $bcEnCours = DB::table('bons_commande')->insertGetId($base + [
        'code_bon_commande' => 'BC-EN-COURS',
        'reference_externe' => 'REF-EN-COURS',
        'created_at' => '2026-01-02 08:00:00',
        'updated_at' => '2026-01-02 08:00:00',
    ]);

    DB::table('bons_commande')->insert($base + [
        'code_bon_commande' => 'BC-SANS-BORDEREAU',
        'reference_externe' => 'REF-SANS-BORDEREAU',
        'created_at' => '2026-01-01 08:00:00',
        'updated_at' => '2026-01-01 08:00:00',
    ]);

    DB::table('bons_commande')->insert(array_merge($base, [
        'code_bon_commande' => 'BC-CONSTRUCTION',
        'reference_externe' => 'REF-CONSTRUCTION',
        'agence_id' => $agenceConstruction->id,
        'created_at' => '2026-02-01 08:00:00',
        'updated_at' => '2026-02-01 08:00:00',
    ]));

    DB::table('bordereaux_livraison')->insert([
        'numero_bordereau' => 'BL-LIVRE',
        'bon_commande_id' => $bcLivre,
        'statut' => 'livre',
        'date_livraison_prevue' => '2026-01-10',
        'created_at' => '2026-01-05 08:00:00',
        'updated_at' => '2026-01-05 08:00:00',
    ]);

    DB::table('bordereaux_livraison')->insert([
        'numero_bordereau' => 'BL-EN-COURS',
        'bon_commande_id' => $bcEnCours,
        'statut' => 'en_cours',
        'date_livraison_prevue' => '2026-01-12',
        'created_at' => '2026-01-05 08:00:00',
        'updated_at' => '2026-01-05 08:00:00',
    ]);

    $reponse = $this->actingAs($utilisateur)->getJson('/api/bons-commande?per_page=2');

    $reponse->assertOk();

    $payload = $reponse->json();

    expect($payload['data'])->toHaveCount(2)
        ->and($payload['total'])->toBe(3)
        ->and($payload['per_page'])->toBe(2)
        ->and($payload['last_page'])->toBe(2)
        ->and($payload['data'][0]['code_bon_commande'])->toBe('BC-LIVRE')
        ->and($payload['data'][0]['est_livre'])->toBeTrue()
        ->and($payload['data'][0]['statut_livraison'])->toBe('livre')
        ->and($payload['data'][0]['bordereau_livre']['numero_bordereau'])->toBe('BL-LIVRE')
        ->and($payload['data'][0])->not->toHaveKey('lignes')
        ->and(collect($payload['data'])->every(fn (array $bc): bool => ! array_key_exists('lignes', $bc)))->toBeTrue();

    $filtrees = $this->actingAs($utilisateur)->getJson('/api/bons-commande?reference_externe=REF-EN-COURS');

    $filtrees->assertOk();

    expect($filtrees->json('data'))->toHaveCount(1)
        ->and($filtrees->json('data.0.code_bon_commande'))->toBe('BC-EN-COURS')
        ->and($filtrees->json('data.0.est_livre'))->toBeFalse()
        ->and($filtrees->json('data.0.statut_livraison'))->toBe('en_cours');
});
