<?php

use App\Models\Commercial;
use App\Models\User;
use App\Models\Vendeur;
use App\Services\CommissionCalculationService;
use App\Services\PerformanceVentesService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');

    creerSchemaPerformanceCommission();
});

function creerSchemaPerformanceCommission(): void
{
    $tables = [
        'avoirs',
        'paiements',
        'ligne_factures',
        'ligne_facture_vente_directs',
        'ligne_proformas',
        'ligne_bons_commande',
        'articles',
        'factures',
        'facture_vente_directs',
        'bons_commande',
        'proformas',
        'clients',
        'commerciaux',
        'vendeurs',
        'agences',
        'activity_logs',
        'user_roles',
        'roles',
        'users',
        'parametre_societes',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->string('nom')->nullable();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->boolean('is_active')->nullable();
        $table->timestamps();
    });

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('action')->nullable();
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->text('description')->nullable();
        $table->json('properties')->nullable();
        $table->string('ip_address')->nullable();
        $table->string('user_agent')->nullable();
        $table->string('route')->nullable();
        $table->string('method')->nullable();
        $table->timestamp('performed_at')->nullable();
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
        $table->integer('level')->default(0);
        $table->timestamps();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('role_id');
        $table->boolean('is_active')->default(true);
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('identifiant')->nullable();
        $table->string('libelle')->nullable();
        $table->string('ville')->nullable();
        $table->string('statut')->default('active');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_factures', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('article_id')->nullable();
        $table->string('nom')->nullable();
        $table->decimal('quantite', 14, 2)->default(0);
        $table->decimal('prix_vente_ht', 14, 2)->default(0);
        $table->decimal('taux_tva', 8, 2)->default(0);
        $table->decimal('total_ligne_ht', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('ligne_facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->unsignedBigInteger('article_id')->nullable();
        $table->decimal('quantite', 14, 2)->default(0);
        $table->decimal('prix_vente_ht', 14, 2)->default(0);
        $table->decimal('tva', 8, 2)->default(0);
        $table->decimal('total_ligne_ht', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('ligne_proformas', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('proforma_id')->nullable();
        $table->unsignedBigInteger('article_id')->nullable();
        $table->decimal('quantite', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('ligne_bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->unsignedBigInteger('article_id')->nullable();
        $table->decimal('quantite', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->string('email')->nullable();
        $table->string('statut')->nullable();
        $table->string('sexe')->nullable();
        $table->date('date_embauche')->nullable();
        $table->date('date_naissance')->nullable();
        $table->decimal('objectif_mensuel', 14, 2)->default(0);
        $table->decimal('objectif_annuel', 14, 2)->default(0);
        $table->decimal('chiffre_affaires_actuel', 14, 2)->default(0);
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
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->string('statut')->nullable();
        $table->boolean('actif')->default(true);
        $table->date('date_embauche')->nullable();
        $table->date('date_naissance')->nullable();
        $table->decimal('objectif_mensuel', 14, 2)->default(0);
        $table->decimal('objectif_annuel', 14, 2)->default(0);
        $table->decimal('chiffre_affaires_actuel', 14, 2)->default(0);
        $table->decimal('commission_base', 8, 2)->default(0);
        $table->decimal('commission_supplementaire', 8, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('code_facture')->nullable();
        $table->date('date_facture')->nullable();
        $table->string('acheteur')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->unsignedBigInteger('vendeur_id')->nullable();
        $table->decimal('acompte', 14, 2)->default(0);
        $table->decimal('total_ttc', 14, 2)->default(0);
        $table->string('statut')->nullable();
        $table->string('type_document')->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('code_facture')->nullable();
        $table->date('date_facture')->nullable();
        $table->string('acheteur')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->unsignedBigInteger('vendeur_id')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('source_bordereau_id')->nullable();
        $table->decimal('acompte', 14, 2)->default(0);
        $table->decimal('avance', 14, 2)->default(0);
        $table->decimal('total_ttc', 14, 2)->default(0);
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('proformas', function (Blueprint $table): void {
        $table->id();
        $table->string('code_proforma')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->string('client_detail')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('acheteur')->nullable();
        $table->decimal('total_ttc', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->date('date_proforma')->nullable();
        $table->boolean('converti')->default(false);
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('bon_commande_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('bons_commande', function (Blueprint $table): void {
        $table->id();
        $table->string('code_bon_commande')->nullable();
        $table->unsignedBigInteger('client_id')->nullable();
        $table->string('client_detail')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->unsignedBigInteger('commercial_id')->nullable();
        $table->string('acheteur')->nullable();
        $table->decimal('total_ttc', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->date('date_bon_commande')->nullable();
        $table->boolean('converti')->default(false);
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('proforma_id')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_id')->nullable();
        $table->unsignedBigInteger('facture_vente_direct_id')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->string('code_avoir')->nullable();
        $table->unsignedBigInteger('facture_reference')->nullable();
        $table->string('facture_type')->nullable();
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->string('statut')->nullable();
        $table->timestamps();
    });
}

function creerUtilisateurPerformanceCommission(): User
{
    $id = DB::table('users')->insertGetId([
        'name' => 'Admin performances',
        'email' => 'performances-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'role' => 'super_admin',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return User::findOrFail($id);
}

function creerUtilisateurCommercialPerformance(Commercial $commercial): User
{
    $id = DB::table('users')->insertGetId([
        'name' => $commercial->nom_complet,
        'email' => 'commercial-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => 'App\\Models\\Commercial',
        'authenticatable_id' => $commercial->id,
        'role' => 'commercial',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return User::findOrFail($id);
}

function creerCommercialPerformance(array $attributs = []): Commercial
{
    $id = DB::table('commerciaux')->insertGetId(array_merge([
        'code' => 'COM-'.uniqid(),
        'nom' => 'Dupont',
        'prenom' => 'Marie',
        'statut' => 'actif',
        'objectif_mensuel' => 100000,
        'objectif_annuel' => 1200000,
        'chiffre_affaires_actuel' => 0,
        'commission_base' => 5,
        'commission_supplementaire' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));

    return Commercial::findOrFail($id);
}

function creerVendeurPerformance(array $attributs = []): Vendeur
{
    $agenceId = DB::table('agences')->insertGetId([
        'identifiant' => 'AG-'.uniqid(),
        'libelle' => 'Agence Douala',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $id = DB::table('vendeurs')->insertGetId(array_merge([
        'code' => 'VEN-'.uniqid(),
        'nom' => 'Ngando',
        'prenom' => 'Paul',
        'agence_id' => $agenceId,
        'statut' => 'actif',
        'actif' => true,
        'objectif_mensuel' => 100000,
        'objectif_annuel' => 1200000,
        'chiffre_affaires_actuel' => 0,
        'commission_base' => 3,
        'commission_supplementaire' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));

    return Vendeur::findOrFail($id);
}

function creerFactureDirectePerformance(array $attributs = []): int
{
    return DB::table('facture_vente_directs')->insertGetId(array_merge([
        'code_facture' => 'FV-'.uniqid(),
        'date_facture' => now()->toDateString(),
        'acheteur' => 'Client direct',
        'commercial_id' => null,
        'vendeur_id' => null,
        'acompte' => 0,
        'total_ttc' => 0,
        'statut' => 'validee',
        'type_document' => 'facture',
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));
}

function creerFactureConversionPerformance(array $attributs = []): int
{
    return DB::table('factures')->insertGetId(array_merge([
        'code_facture' => 'FC-'.uniqid(),
        'date_facture' => now()->toDateString(),
        'acheteur' => 'Client conversion',
        'commercial_id' => null,
        'vendeur_id' => null,
        'source_bordereau_id' => crc32(uniqid('bordereau')),
        'acompte' => 0,
        'avance' => 0,
        'total_ttc' => 0,
        'statut' => 'validee',
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));
}

function creerProformaPerformance(array $attributs = []): int
{
    return DB::table('proformas')->insertGetId(array_merge([
        'code_proforma' => 'PR-'.uniqid(),
        'date_proforma' => now()->toDateString(),
        'acheteur' => 'Client proforma',
        'statut' => 'validee',
        'converti' => false,
        'total_ttc' => 0,
        'montant_ttc' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));
}

function creerBonCommandePerformance(array $attributs = []): int
{
    return DB::table('bons_commande')->insertGetId(array_merge([
        'code_bon_commande' => 'BC-'.uniqid(),
        'date_bon_commande' => now()->toDateString(),
        'acheteur' => 'Client bon de commande',
        'statut' => 'validee',
        'converti' => false,
        'total_ttc' => 0,
        'montant_ttc' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributs));
}

function creerPaiementPerformance(string $colonne, int $factureId, float $montant): void
{
    DB::table('paiements')->insert([
        $colonne => $factureId,
        'montant' => $montant,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function creerAvoirPerformance(int $factureReference, string $factureType, float $montant, string $statut = 'valide'): void
{
    DB::table('avoirs')->insert([
        'code_avoir' => 'AV-'.uniqid(),
        'facture_reference' => $factureReference,
        'facture_type' => $factureType,
        'montant_ttc' => $montant,
        'statut' => $statut,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('calcule les commissions sur les ventes directes et les conversions validées uniquement', function (): void {
    $commercial = creerCommercialPerformance();

    creerFactureDirectePerformance([
        'commercial_id' => $commercial->id,
        'acheteur' => 'Client A',
        'total_ttc' => 100000,
    ]);
    creerFactureConversionPerformance([
        'commercial_id' => $commercial->id,
        'acheteur' => 'Client B',
        'total_ttc' => 50000,
    ]);

    creerFactureDirectePerformance([
        'commercial_id' => $commercial->id,
        'total_ttc' => 999999,
        'type_document' => 'bon_livraison',
    ]);
    creerFactureDirectePerformance([
        'commercial_id' => $commercial->id,
        'total_ttc' => 888888,
        'statut' => 'annulee',
    ]);
    creerFactureDirectePerformance([
        'commercial_id' => $commercial->id,
        'total_ttc' => 777777,
        'date_facture' => now()->subMonth()->toDateString(),
    ]);
    creerFactureConversionPerformance([
        'commercial_id' => $commercial->id,
        'total_ttc' => 666666,
        'source_bordereau_id' => null,
    ]);
    creerFactureConversionPerformance([
        'commercial_id' => $commercial->id,
        'total_ttc' => 555555,
        'statut' => 'en_attente',
    ]);

    $rapport = app(PerformanceVentesService::class)->rapport('commercial', $commercial->id, ['periode' => 'mois']);

    expect($rapport['statistiques']['total_ventes'])->toBe(2)
        ->and($rapport['statistiques']['total_ca'])->toBe(150000.0)
        ->and($rapport['commissions']['base'])->toBe(7500.0)
        ->and($rapport['commissions']['supplementaire'])->toBe(3000.0)
        ->and($rapport['commissions']['totale'])->toBe(10500.0)
        ->and($rapport['statistiques']['objectif'])->toBe(100000.0)
        ->and($rapport['statistiques']['realisation_objectif'])->toBe(150.0)
        ->and($rapport['palier']['code'])->toBe('objectif_atteint')
        ->and($rapport['factures'])->toHaveCount(2)
        ->and(array_column($rapport['factures'], 'source'))->toContain('vente_directe', 'conversion_bordereau');
});

it('affiche avance, acompte, encaissement et créances sans changer l’assiette de commission', function (): void {
    $vendeur = creerVendeurPerformance();

    $directe = creerFactureDirectePerformance([
        'vendeur_id' => $vendeur->id,
        'total_ttc' => 100000,
        'acompte' => 20000,
    ]);
    creerPaiementPerformance('facture_vente_direct_id', $directe, 30000);
    creerAvoirPerformance($directe, 'facture_vente_direct', 5000);

    $conversion = creerFactureConversionPerformance([
        'vendeur_id' => $vendeur->id,
        'total_ttc' => 40000,
        'acompte' => 10000,
        'avance' => 5000,
    ]);
    creerPaiementPerformance('facture_id', $conversion, 25000);

    $rapport = app(PerformanceVentesService::class)->rapport('vendeur', $vendeur->id, ['periode' => 'mois']);

    expect($rapport['statistiques']['avance'])->toBe(5000.0)
        ->and($rapport['statistiques']['acompte'])->toBe(30000.0)
        ->and($rapport['statistiques']['encaisse'])->toBe(90000.0)
        ->and($rapport['statistiques']['avoirs'])->toBe(5000.0)
        ->and($rapport['statistiques']['en_creance'])->toBe(45000.0)
        ->and($rapport['statistiques']['factures_soldees'])->toBe(1)
        ->and($rapport['commissions']['ca_total'])->toBe(140000.0)
        ->and($rapport['commissions']['totale'])->toBe(5600.0);

    $factures = collect($rapport['factures'])->keyBy(
        fn (array $facture): string => $facture['source'].'-'.$facture['id'],
    );
    expect($factures->get('conversion_bordereau-'.$conversion)['est_soldee'])->toBeTrue()
        ->and($factures->get('vente_directe-'.$directe)['est_soldee'])->toBeFalse();
});

it('expose les performances des commerciaux avec tri, paliers et validation de période', function (): void {
    $this->actingAs(creerUtilisateurPerformanceCommission());

    $premier = creerCommercialPerformance(['nom' => 'Alpha', 'commission_base' => 5, 'commission_supplementaire' => 0]);
    $second = creerCommercialPerformance(['nom' => 'Beta', 'commission_base' => 10, 'commission_supplementaire' => 0]);

    creerFactureDirectePerformance(['commercial_id' => $premier->id, 'total_ttc' => 20000]);
    creerFactureDirectePerformance(['commercial_id' => $second->id, 'total_ttc' => 150000]);

    $reponse = $this->getJson('/commerciaux/performances?tri=commission_totale&ordre=desc');

    $reponse->assertSuccessful()
        ->assertJsonPath('tri', 'commission_totale')
        ->assertJsonPath('total', 2);

    $donnees = $reponse->json('data');
    expect($donnees[0]['id'])->toBe($second->id)
        ->and($donnees[0]['commission_totale'])->toBe(15000)
        ->and($donnees[0]['palier'])->toBe('objectif_atteint')
        ->and($donnees[1]['palier'])->toBe('faible');

    $this->getJson('/commerciaux/performances?periode=invalide')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('periode');

    $this->getJson('/commerciaux/performances?periode=personnalise&date_debut=2026-02-01&date_fin=2026-01-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('date_fin');
});

it('expose les performances des vendeurs et conserve les clés des rapports existants', function (): void {
    $this->actingAs(creerUtilisateurPerformanceCommission());

    $vendeur = creerVendeurPerformance();
    $commercial = creerCommercialPerformance();

    creerFactureConversionPerformance([
        'vendeur_id' => $vendeur->id,
        'commercial_id' => $commercial->id,
        'total_ttc' => 80000,
        'avance' => 10000,
        'acompte' => 20000,
    ]);
    creerPaiementPerformance('facture_id', DB::table('factures')->max('id'), 30000);

    $performances = $this->getJson('/vendeurs/performances?tri=ca_total');
    $performances->assertSuccessful()->assertJsonPath('total', 1);
    expect($performances->json('data.0.nom'))->toBe('Ngando Paul')
        ->and($performances->json('data.0.agence'))->toBe('Agence Douala')
        ->and($performances->json('data.0.ca_total'))->toBe(80000);

    $rapport = $this->getJson("/commerciaux/{$commercial->id}/rapport-performance?periode=mois");
    $rapport->assertSuccessful()
        ->assertJsonPath('statistiques.total_ca', 80000)
        ->assertJsonPath('statistiques.factures_soldees', 0)
        ->assertJsonPath('statistiques.avance', 10000)
        ->assertJsonPath('commissions.totale', 5600);
    expect($rapport->json('factures'))->toHaveCount(1);

    $this->getJson("/commerciaux/{$commercial->id}/calculer-commissions?periode=mois")
        ->assertSuccessful()
        ->assertJsonPath('ventes.total_ca', 80000)
        ->assertJsonPath('commissions.totale', 5600)
        ->assertJsonPath('taux.base', 5);

    $this->getJson("/vendeurs/{$vendeur->id}/rapport-performance?periode=mois")
        ->assertSuccessful()
        ->assertJsonPath('statistiques.total_ca', 80000);

    $this->getJson("/commissions/commercial/{$commercial->id}")
        ->assertSuccessful()
        ->assertJsonPath('commissions.ca_total', 80000)
        ->assertJsonPath('commissions.commission_totale', 5600);
});

it('ne qualifie pas la performance lorsque aucun objectif n’est défini', function (): void {
    $commercial = creerCommercialPerformance(['objectif_mensuel' => 0, 'objectif_annuel' => 0]);
    creerFactureDirectePerformance(['commercial_id' => $commercial->id, 'total_ttc' => 150000]);

    $service = app(PerformanceVentesService::class);
    $rapport = $service->rapport('commercial', $commercial->id, ['periode' => 'mois']);

    expect($rapport['statistiques']['total_ca'])->toBe(150000.0)
        ->and($rapport['statistiques']['objectif_defini'])->toBeFalse()
        ->and($rapport['statistiques']['realisation_objectif'])->toBe(0.0)
        ->and($rapport['palier']['code'])->toBe('sans_objectif');

    $performances = $service->performances('commercial', ['periode' => 'mois']);

    expect($performances['data'][0]['objectif_defini'])->toBeFalse()
        ->and($performances['data'][0]['palier'])->toBe('sans_objectif')
        ->and($performances['data'][0]['palier_label'])->toBe('Objectif non défini');
});

it('applique des paliers cohérents et adapte l’objectif à la période', function (): void {
    $calcul = app(CommissionCalculationService::class);

    expect($calcul->calculer(100000, 5, 2))
        ->toMatchArray([
            'commission_base' => 5000.0,
            'commission_supplementaire' => 2000.0,
            'commission_totale' => 7000.0,
        ])
        ->and($calcul->realisation(80000, 100000))->toBe(80.0)
        ->and($calcul->realisation(1000, 0))->toBe(0.0)
        ->and($calcul->palier(120)['code'])->toBe('objectif_atteint')
        ->and($calcul->palier(85)['code'])->toBe('proche_objectif')
        ->and($calcul->palier(60)['code'])->toBe('intermediaire')
        ->and($calcul->palier(20)['code'])->toBe('faible')
        ->and($calcul->palier(95, 0)['code'])->toBe('sans_objectif');

    $performances = app(PerformanceVentesService::class);
    $debut = now()->startOfMonth();
    $fin = now()->endOfMonth();

    expect($performances->objectifPourPeriode(100000, 1500000, 'mois', $debut, $fin))->toBe(100000.0)
        ->and($performances->objectifPourPeriode(100000, 1500000, 'trimestre', $debut, $fin))->toBe(300000.0)
        ->and($performances->objectifPourPeriode(100000, 1500000, 'annee', $debut, $fin))->toBe(1500000.0)
        ->and($performances->objectifPourPeriode(100000, 0, 'annee', $debut, $fin))->toBe(1200000.0);
});

it('alimente le tableau de bord commercial avec les deux sources de facturation', function (): void {
    $commercial = creerCommercialPerformance(['nom' => 'Dupont', 'prenom' => 'Marie']);
    $collegue = creerCommercialPerformance([
        'nom' => 'Beta',
        'prenom' => 'Leader',
        'commission_base' => 0,
        'commission_supplementaire' => 0,
    ]);
    $utilisateur = creerUtilisateurCommercialPerformance($commercial);

    creerFactureDirectePerformance([
        'commercial_id' => $commercial->id,
        'acheteur' => 'Client A',
        'total_ttc' => 100000,
        'statut' => 'validée',
    ]);
    $conversion = creerFactureConversionPerformance([
        'commercial_id' => $commercial->id,
        'acheteur' => 'Client B',
        'total_ttc' => 50000,
    ]);
    creerFactureDirectePerformance([
        'commercial_id' => $collegue->id,
        'total_ttc' => 300000,
    ]);
    creerProformaPerformance([
        'commercial_id' => $commercial->id,
        'total_ttc' => 60000,
        'montant_ttc' => 60000,
    ]);
    creerBonCommandePerformance([
        'commercial_id' => $commercial->id,
        'total_ttc' => 70000,
        'montant_ttc' => 70000,
    ]);

    $reponse = $this->actingAs($utilisateur)->getJson('/api/dashboard-commercial');

    $reponse->assertSuccessful()
        ->assertJsonStructure([
            'commercial',
            'statistiques',
            'proformas',
            'factures',
            'commissions',
            'objectifs',
            'topClients',
            'graphique',
            'classement',
            'pipeline',
            'sources',
            'encaissement',
            'periode',
            'documents_recents',
        ])
        ->assertJsonPath('commercial.nom_complet', 'Dupont Marie')
        ->assertJsonPath('statistiques.ca_mois', 150000)
        ->assertJsonPath('statistiques.ca_annuel', 150000)
        ->assertJsonPath('statistiques.factures_mois', 2)
        ->assertJsonPath('statistiques.total_factures', 2)
        ->assertJsonPath('commissions.commission_totale', 10500)
        ->assertJsonPath('objectifs.realisation_mensuelle', 150)
        ->assertJsonPath('classement.rang', 2)
        ->assertJsonPath('classement.total', 2)
        ->assertJsonPath('pipeline.ca_proformas', 60000)
        ->assertJsonPath('pipeline.ca_bons_commandes', 70000);

    $documents = array_column($reponse->json('documents_recents'), 'type_document');
    $sources = array_column($reponse->json('sources'), 'libelle');
    $graphique = $reponse->json('graphique');

    expect($documents)->toContain('facture_convertie')
        ->and($sources)->toContain('Vente directe', 'Conversion de bordereau')
        ->and(end($graphique)['ca'])->toBe(150000);

    $this->getJson("/api/dashboard-commercial/document/{$conversion}?type=facture_convertie")
        ->assertSuccessful()
        ->assertJsonPath('type_document', 'facture_convertie')
        ->assertJsonPath('total_ttc', 50000);

    $this->actingAs(creerUtilisateurPerformanceCommission())
        ->getJson('/api/dashboard-commercial')
        ->assertForbidden();
});
