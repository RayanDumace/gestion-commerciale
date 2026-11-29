<?php

use App\Http\Controllers\ChiffreMensuelComptableController;
use App\Http\Controllers\ChiffresAffairesController;
use App\Http\Controllers\EcritureComptableController;
use App\Http\Controllers\VendeurDashboardController;
use App\Services\ComptabilisationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function creerSchemaComptabiliteUuid(): void
{
    $tables = [
        'lignes_ecritures', 'ecritures_comptables', 'avoirs', 'paiements',
        'factures', 'facture_vente_directs', 'vendeurs', 'commerciaux',
        'clients', 'agences', 'parametre_societes', 'plans_comptables_standards',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->timestamps();
    });

    Schema::create('plans_comptables_standards', function (Blueprint $table): void {
        $table->id();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->boolean('actif')->default(false);
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('libelle');
        $table->string('statut')->default('active');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->timestamps();
    });

    Schema::create('vendeurs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->timestamps();
    });

    $colonnesFacture = function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code_facture')->nullable();
        $table->date('date_facture')->nullable();
        $table->string('client_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->string('commercial_uuid')->nullable();
        $table->string('vendeur_uuid')->nullable();
        $table->string('vendeur')->nullable();
        $table->string('mode_paiement')->nullable();
        $table->string('statut')->nullable();
        $table->decimal('montant_ht', 14, 2)->default(0);
        $table->decimal('total_ht', 14, 2)->default(0);
        $table->decimal('montant_tva', 14, 2)->default(0);
        $table->decimal('montant_precompte', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->decimal('total_ttc', 14, 2)->default(0);
        $table->decimal('acompte', 14, 2)->default(0);
        $table->timestamps();
    };

    Schema::create('facture_vente_directs', $colonnesFacture);
    Schema::create('factures', $colonnesFacture);

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->string('facture_vente_direct_uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_reference')->nullable();
        $table->string('facture_type')->nullable();
        $table->string('statut')->nullable();
        $table->string('code_avoir')->nullable();
        $table->date('date_avoir')->nullable();
        $table->string('client_uuid')->nullable();
        $table->decimal('montant_ht', 14, 2)->default(0);
        $table->decimal('montant_tva', 14, 2)->default(0);
        $table->decimal('montant_precompte', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('ecritures_comptables', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->string('numero')->nullable();
        $table->date('date_ecriture')->nullable();
        $table->string('libelle')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
        $table->string('statut')->nullable();
        $table->string('type_source')->nullable();
        $table->unsignedBigInteger('source_id')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_ecritures', function (Blueprint $table): void {
        $table->id();
        $table->string('ecriture_uuid')->nullable();
        $table->string('compte')->nullable();
        $table->string('libelle')->nullable();
        $table->decimal('debit', 14, 2)->default(0);
        $table->decimal('credit', 14, 2)->default(0);
        $table->timestamps();
    });
}

function peuplerDonneesComptabiliteUuid(): array
{
    DB::table('parametre_societes')->insert([
        'afficher_agences_construction' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('plans_comptables_standards')->insert([
        'code' => 'SYSCOHADA',
        'nom' => 'Plan comptable test',
        'actif' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $agenceUuid = (string) Str::uuid();
    $clientUuid = (string) Str::uuid();
    $commercialUuid = (string) Str::uuid();
    $vendeurUuid = (string) Str::uuid();
    $factureUuid = (string) Str::uuid();
    $factureConvertieUuid = (string) Str::uuid();

    DB::table('agences')->insert([
        'id' => 1, 'uuid' => $agenceUuid, 'libelle' => 'Agence UUID',
        'statut' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('clients')->insert([
        'id' => 1, 'uuid' => $clientUuid, 'code' => 'CLI-UUID', 'nom' => 'Client UUID',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('commerciaux')->insert([
        'id' => 1, 'uuid' => $commercialUuid, 'nom' => 'Commercial', 'prenom' => 'UUID',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('vendeurs')->insert([
        'id' => 1, 'uuid' => $vendeurUuid, 'nom' => 'Vendeur', 'prenom' => 'UUID',
        'agence_uuid' => $agenceUuid, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $champsFacture = static fn (string $uuid, string $code): array => [
        'id' => 1,
        'uuid' => $uuid,
        'code_facture' => $code,
        'date_facture' => '2026-06-15',
        'client_uuid' => $clientUuid,
        'agence_uuid' => $agenceUuid,
        'commercial_uuid' => $commercialUuid,
        'vendeur_uuid' => $vendeurUuid,
        'vendeur' => 'UUID Vendeur',
        'mode_paiement' => 'espece',
        'statut' => 'validee',
        'montant_ht' => 1000,
        'total_ht' => 1000,
        'montant_tva' => 200,
        'montant_ttc' => 1200,
        'total_ttc' => 1200,
        'acompte' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ];

    DB::table('facture_vente_directs')->insert($champsFacture($factureUuid, 'FD-UUID-1'));
    DB::table('factures')->insert($champsFacture($factureConvertieUuid, 'FC-UUID-1'));

    DB::table('paiements')->insert([
        'facture_vente_direct_uuid' => $factureUuid,
        'montant' => 300,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('paiements')->insert([
        'facture_uuid' => $factureConvertieUuid,
        'montant' => 300,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('avoirs')->insert([
        'facture_reference' => 1,
        'facture_type' => 'facture_vente_direct',
        'statut' => 'valide',
        'code_avoir' => 'AV-UUID-1',
        'date_avoir' => '2026-06-20',
        'client_uuid' => $clientUuid,
        'montant_ttc' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return compact('agenceUuid', 'clientUuid', 'commercialUuid', 'vendeurUuid', 'factureUuid');
}

beforeEach(function (): void {
    creerSchemaComptabiliteUuid();
    $this->identifiantsUuid = peuplerDonneesComptabiliteUuid();
});

afterEach(function (): void {
    foreach ([
        'lignes_ecritures', 'ecritures_comptables', 'avoirs', 'paiements',
        'factures', 'facture_vente_directs', 'vendeurs', 'commerciaux',
        'clients', 'agences', 'parametre_societes', 'plans_comptables_standards',
    ] as $table) {
        Schema::dropIfExists($table);
    }
});

it('enregistre les écritures en utilisant uniquement les colonnes UUID du schéma', function (): void {
    expect(Schema::hasColumn('ecritures_comptables', 'facture_id'))->toBeFalse()
        ->and(Schema::hasColumn('lignes_ecritures', 'ecriture_id'))->toBeFalse()
        ->and(Schema::hasColumn('ecritures_comptables', 'uuid'))->toBeTrue();

    (new ComptabilisationService)->enregistrerEcritures([[
        'numero' => 'EC-UUID-1',
        'date' => '2026-06-15',
        'libelle' => 'Vente UUID',
        'lignes' => [
            ['compte' => '411', 'libelle' => 'Client UUID', 'debit' => 1200, 'credit' => 0],
            ['compte' => '701', 'libelle' => 'Vente UUID', 'debit' => 0, 'credit' => 1200],
        ],
    ]], 1);

    $ecriture = DB::table('ecritures_comptables')->first();

    expect($ecriture)->not->toBeNull()
        ->and($ecriture->facture_uuid)->toBe($this->identifiantsUuid['factureUuid'])
        ->and($ecriture->uuid)->not->toBeNull();

    $lignes = DB::table('lignes_ecritures')->get();

    expect($lignes)->toHaveCount(2)
        ->and($lignes->pluck('ecriture_uuid')->unique()->all())->toBe([$ecriture->uuid]);
});

it('joint les lignes d’écritures par UUID dans la balance', function (): void {
    $uuidEcriture = (string) Str::uuid();
    DB::table('ecritures_comptables')->insert([
        'uuid' => $uuidEcriture,
        'facture_uuid' => $this->identifiantsUuid['factureUuid'],
        'numero' => 'EC-UUID-2',
        'date_ecriture' => '2026-06-15',
        'libelle' => 'Vente UUID',
        'montant' => 1200,
        'statut' => 'validée',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('lignes_ecritures')->insert([
        ['ecriture_uuid' => $uuidEcriture, 'compte' => '411000', 'debit' => 1200, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
        ['ecriture_uuid' => $uuidEcriture, 'compte' => '701000', 'debit' => 0, 'credit' => 1200, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $donnees = (new EcritureComptableController)
        ->balance(Request::create('/ecritures-comptables/balance'))
        ->getData(true);

    expect($donnees['balance'])->toHaveCount(2)
        ->and((float) $donnees['total_debit'])->toBe(1200.0)
        ->and((float) $donnees['solde_general'])->toBe(0.0);
});

it('calcule le chiffre mensuel et le top clients sans colonnes de clés entières', function (): void {
    $controleur = new ChiffreMensuelComptableController;
    $requete = Request::create('/?mois=6&annee=2026');

    $indicateurs = $controleur->indicateurs($requete)->getData(true);

    expect((float) $indicateurs['ca_ttc'])->toBe(2400.0)
        ->and((float) $indicateurs['montant_paye'])->toBe(600.0)
        ->and((float) $indicateurs['montant_avoirs'])->toBe(100.0)
        ->and($indicateurs['nombre_factures'])->toBe(2);

    $clients = $controleur->topClients(clone $requete)->getData(true);

    expect($clients)->toHaveCount(1)
        ->and($clients[0]['libelle'])->toBe('Client UUID');
});

it('filtre les vendeurs par la colonne UUID présente dans le schéma', function (): void {
    $controleur = new VendeurDashboardController;
    $methode = new ReflectionMethod($controleur, 'filtreVendeur');
    $methode->setAccessible(true);

    [$colonne, $valeur] = $methode->invoke($controleur, 'facture_vente_directs', 1);

    expect($colonne)->toBe('vendeur_uuid')
        ->and($valeur)->toBe($this->identifiantsUuid['vendeurUuid']);
});

it('dénombre les clients via l’alias UUID des factures analysées', function (): void {
    $controleur = new ChiffresAffairesController;
    $methode = new ReflectionMethod($controleur, 'resumeVentes');
    $methode->setAccessible(true);

    $resume = $methode->invoke($controleur, Request::create('/?date_debut=2026-06-01&date_fin=2026-06-30'));

    expect($resume['nombre_clients'])->toBe(1)
        ->and($resume['total_ventes'])->toBe(2);
});
