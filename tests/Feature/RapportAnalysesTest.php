<?php

use App\Models\User;
use App\Services\ChiffreAffaireAnalyseService;
use App\Services\RapportAnalysesService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

const RAPPORT_AGENCE_UUID = '00000000-0000-4000-8000-000000000001';
const RAPPORT_AGENCE_2_UUID = '00000000-0000-4000-8000-000000000002';
const RAPPORT_ARTICLE_UUID = '10000000-0000-4000-8000-000000000001';
const RAPPORT_ARTICLE_2_UUID = '10000000-0000-4000-8000-000000000002';
const RAPPORT_CAISSE_UUID = '20000000-0000-4000-8000-000000000001';
const RAPPORT_COMMERCIAL_UUID = '30000000-0000-4000-8000-000000000001';
const RAPPORT_VENDEUR_UUID = '30000000-0000-4000-8000-000000000002';
const RAPPORT_CLIENT_UUID = '40000000-0000-4000-8000-000000000001';
const RAPPORT_CATEGORIE_UUID = '50000000-0000-4000-8000-000000000001';

function creerSchemaRapportAnalyses(): void
{
    $tables = [
        'productions', 'ordres_production', 'stock_production', 'mouvements_stock',
        'stocks_par_agence', 'suivi_creances', 'mouvements_caisse', 'caisses',
        'comptes_bancaires', 'factures', 'facture_vente_directs', 'articles',
        'categorie_articles', 'commerciaux', 'clients', 'vendeurs', 'agences', 'users',
    ];

    foreach ($tables as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('libelle');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('vendeurs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->string('prenom')->nullable();
        $table->timestamps();
    });

    Schema::create('categorie_articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('libelle')->nullable();
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code');
        $table->string('nom');
        $table->decimal('prix_achat', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('caisses', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->string('caissier_uuid')->nullable();
        $table->string('nom_caisse');
        $table->decimal('solde_initial', 14, 2)->default(0);
        $table->decimal('solde_actuel', 14, 2)->default(0);
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('mouvements_caisse', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('caisse_uuid')->nullable();
        $table->string('type_mouvement')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
        $table->string('description')->nullable();
        $table->string('reference')->nullable();
        $table->date('date_operation')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('comptes_bancaires', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->decimal('solde', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('suivi_creances', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('reference')->nullable();
        $table->string('client_uuid')->nullable();
        $table->decimal('montant_initial', 14, 2)->default(0);
        $table->decimal('acompte_initial', 14, 2)->default(0);
        $table->decimal('montant_restant', 14, 2)->default(0);
        $table->decimal('pourcentage_paye', 8, 2)->default(0);
        $table->string('statut_suivi')->nullable();
        $table->date('date_dernier_paiement')->nullable();
        $table->integer('nombre_relances')->default(0);
        $table->timestamps();
    });

    Schema::create('stocks_par_agence', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->string('entrepot_uuid')->nullable();
        $table->decimal('stock_actuel', 14, 2)->default(0);
        $table->decimal('stock_min', 14, 2)->default(0);
        $table->decimal('stock_max', 14, 2)->default(0);
        $table->decimal('seuil_alerte', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('mouvements_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('type')->nullable();
        $table->date('date')->nullable();
        $table->string('numero')->nullable();
        $table->string('article_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->decimal('quantite', 14, 2)->default(0);
        $table->decimal('prix_unitaire', 14, 2)->default(0);
        $table->decimal('montant_total_ht', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('stock_production', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->string('entrepot_uuid')->nullable();
        $table->decimal('quantite_totale', 14, 2)->default(0);
        $table->decimal('cout_moyen_unitaire', 14, 2)->default(0);
        $table->decimal('valeur_stock', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('ordres_production', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('numero_ordre')->nullable();
        $table->string('article_produit_uuid')->nullable();
        $table->decimal('quantite_a_produire', 14, 2)->default(0);
        $table->decimal('quantite_produite', 14, 2)->default(0);
        $table->date('date_debut')->nullable();
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('productions', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('numero')->nullable();
        $table->string('ordre_production_uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->decimal('quantite_produite', 14, 2)->default(0);
        $table->decimal('quantite_conforme', 14, 2)->default(0);
        $table->decimal('quantite_defectueuse', 14, 2)->default(0);
        $table->date('date_production')->nullable();
        $table->decimal('cout_materiaux', 14, 2)->default(0);
        $table->decimal('cout_main_oeuvre', 14, 2)->default(0);
        $table->decimal('cout_indirect', 14, 2)->default(0);
        $table->decimal('cout_total', 14, 2)->default(0);
        $table->decimal('cout_unitaire', 14, 4)->default(0);
        $table->string('statut')->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });
}

function peuplerDonneesRapportAnalyses(): void
{
    DB::table('agences')->insert([
        ['id' => 1, 'uuid' => RAPPORT_AGENCE_UUID, 'libelle' => 'Agence Centre'],
        ['id' => 2, 'uuid' => RAPPORT_AGENCE_2_UUID, 'libelle' => 'Agence Sud'],
    ]);
    DB::table('clients')->insert([
        ['id' => 1, 'uuid' => RAPPORT_CLIENT_UUID, 'nom' => 'Client Alpha'],
    ]);
    DB::table('commerciaux')->insert([
        ['id' => 1, 'uuid' => RAPPORT_COMMERCIAL_UUID, 'nom' => 'Commercial Jean'],
    ]);
    DB::table('vendeurs')->insert([
        ['id' => 1, 'uuid' => RAPPORT_VENDEUR_UUID, 'nom' => 'Durand', 'prenom' => 'Paul'],
    ]);
    DB::table('categorie_articles')->insert([
        ['id' => 1, 'uuid' => RAPPORT_CATEGORIE_UUID, 'libelle' => 'Boissons'],
    ]);
    DB::table('articles')->insert([
        ['id' => 1, 'uuid' => RAPPORT_ARTICLE_UUID, 'code' => 'ART-1', 'nom' => 'Produit A', 'prix_achat' => 2],
        ['id' => 2, 'uuid' => RAPPORT_ARTICLE_2_UUID, 'code' => 'ART-2', 'nom' => 'Produit B', 'prix_achat' => 5],
    ]);

    DB::table('caisses')->insert([
        ['id' => 1, 'uuid' => RAPPORT_CAISSE_UUID, 'agence_uuid' => RAPPORT_AGENCE_UUID, 'caissier_uuid' => RAPPORT_VENDEUR_UUID, 'nom_caisse' => 'Caisse Centre', 'solde_initial' => 1000, 'solde_actuel' => 1500, 'statut' => 'active'],
        ['id' => 2, 'uuid' => '20000000-0000-4000-8000-000000000002', 'agence_uuid' => RAPPORT_AGENCE_2_UUID, 'caissier_uuid' => null, 'nom_caisse' => 'Caisse Sud', 'solde_initial' => 900, 'solde_actuel' => 1000, 'statut' => 'active'],
    ]);
    DB::table('mouvements_caisse')->insert([
        ['uuid' => '21000000-0000-4000-8000-000000000001', 'caisse_uuid' => RAPPORT_CAISSE_UUID, 'type_mouvement' => 'entree', 'montant' => 500, 'date_operation' => '2026-06-10', 'statut' => 'valide', 'reference' => 'MC-1'],
        ['uuid' => '21000000-0000-4000-8000-000000000002', 'caisse_uuid' => RAPPORT_CAISSE_UUID, 'type_mouvement' => 'sortie', 'montant' => 200, 'date_operation' => '2026-06-12', 'statut' => 'valide', 'reference' => 'MC-2'],
        ['uuid' => '21000000-0000-4000-8000-000000000003', 'caisse_uuid' => '20000000-0000-4000-8000-000000000002', 'type_mouvement' => 'entree', 'montant' => 300, 'date_operation' => '2026-05-11', 'statut' => 'valide', 'reference' => 'MC-3'],
    ]);
    DB::table('comptes_bancaires')->insert([
        ['uuid' => '22000000-0000-4000-8000-000000000001', 'solde' => 5000],
    ]);

    DB::table('suivi_creances')->insert([
        ['uuid' => '23000000-0000-4000-8000-000000000001', 'reference' => 'CR-1', 'client_uuid' => RAPPORT_CLIENT_UUID, 'montant_initial' => 1000, 'acompte_initial' => 600, 'montant_restant' => 400, 'pourcentage_paye' => 60, 'statut_suivi' => 'en_retard', 'nombre_relances' => 2],
        ['uuid' => '23000000-0000-4000-8000-000000000002', 'reference' => 'CR-2', 'client_uuid' => RAPPORT_CLIENT_UUID, 'montant_initial' => 500, 'acompte_initial' => 0, 'montant_restant' => 500, 'pourcentage_paye' => 0, 'statut_suivi' => 'en_cours', 'nombre_relances' => 0],
    ]);

    DB::table('stocks_par_agence')->insert([
        ['uuid' => '24000000-0000-4000-8000-000000000001', 'article_uuid' => RAPPORT_ARTICLE_UUID, 'entrepot_uuid' => RAPPORT_AGENCE_UUID, 'stock_actuel' => 5, 'stock_min' => 10, 'stock_max' => 100, 'seuil_alerte' => 10],
        ['uuid' => '24000000-0000-4000-8000-000000000002', 'article_uuid' => RAPPORT_ARTICLE_2_UUID, 'entrepot_uuid' => RAPPORT_AGENCE_2_UUID, 'stock_actuel' => 50, 'stock_min' => 5, 'stock_max' => 200, 'seuil_alerte' => 5],
    ]);
    DB::table('mouvements_stock')->insert([
        ['uuid' => '25000000-0000-4000-8000-000000000001', 'type' => 'entree', 'date' => '2026-06-05', 'numero' => 'MS-1', 'article_uuid' => RAPPORT_ARTICLE_UUID, 'agence_uuid' => RAPPORT_AGENCE_UUID, 'quantite' => 10, 'prix_unitaire' => 2, 'montant_total_ht' => 20],
        ['uuid' => '25000000-0000-4000-8000-000000000002', 'type' => 'sortie', 'date' => '2026-06-06', 'numero' => 'MS-2', 'article_uuid' => RAPPORT_ARTICLE_UUID, 'agence_uuid' => RAPPORT_AGENCE_2_UUID, 'quantite' => 3, 'prix_unitaire' => 3, 'montant_total_ht' => 9],
    ]);
    DB::table('stock_production')->insert([
        ['uuid' => '26000000-0000-4000-8000-000000000001', 'article_uuid' => RAPPORT_ARTICLE_UUID, 'entrepot_uuid' => RAPPORT_AGENCE_UUID, 'quantite_totale' => 20, 'cout_moyen_unitaire' => 3, 'valeur_stock' => 60],
        ['uuid' => '26000000-0000-4000-8000-000000000002', 'article_uuid' => RAPPORT_ARTICLE_2_UUID, 'entrepot_uuid' => RAPPORT_AGENCE_2_UUID, 'quantite_totale' => 10, 'cout_moyen_unitaire' => 5, 'valeur_stock' => 50],
    ]);

    DB::table('ordres_production')->insert([
        ['id' => 1, 'uuid' => '27000000-0000-4000-8000-000000000001', 'numero_ordre' => 'OP-1', 'article_produit_uuid' => RAPPORT_ARTICLE_UUID, 'quantite_a_produire' => 100, 'quantite_produite' => 80, 'date_debut' => '2026-06-01', 'statut' => 'en_cours'],
        ['id' => 2, 'uuid' => '27000000-0000-4000-8000-000000000002', 'numero_ordre' => 'OP-2', 'article_produit_uuid' => RAPPORT_ARTICLE_2_UUID, 'quantite_a_produire' => 50, 'quantite_produite' => 50, 'date_debut' => '2026-06-02', 'statut' => 'termine'],
    ]);
    DB::table('productions')->insert([
        ['uuid' => '28000000-0000-4000-8000-000000000001', 'numero' => 'PR-1', 'ordre_production_uuid' => '27000000-0000-4000-8000-000000000001', 'article_uuid' => RAPPORT_ARTICLE_UUID, 'quantite_produite' => 80, 'quantite_conforme' => 76, 'quantite_defectueuse' => 4, 'date_production' => '2026-06-03', 'cout_materiaux' => 40, 'cout_main_oeuvre' => 20, 'cout_indirect' => 10, 'cout_total' => 70, 'cout_unitaire' => 0.875, 'statut' => 'terminee'],
        ['uuid' => '28000000-0000-4000-8000-000000000002', 'numero' => 'PR-2', 'ordre_production_uuid' => '27000000-0000-4000-8000-000000000002', 'article_uuid' => RAPPORT_ARTICLE_2_UUID, 'quantite_produite' => 50, 'quantite_conforme' => 50, 'quantite_defectueuse' => 0, 'date_production' => '2026-06-04', 'cout_materiaux' => 50, 'cout_main_oeuvre' => 25, 'cout_indirect' => 5, 'cout_total' => 80, 'cout_unitaire' => 1.6, 'statut' => 'terminee'],
    ]);
}

beforeEach(function (): void {
    URL::forceRootUrl('http://localhost');

    creerSchemaRapportAnalyses();
    peuplerDonneesRapportAnalyses();

    $this->utilisateurRapport = User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Administrateur rapports',
        'email' => 'rapports@test.local',
        'password' => 'password',
    ]));
});

afterEach(function (): void {
    Mockery::close();
});

it('expose les neuf rapports financiers, stock et production', function (): void {
    $reponse = $this->actingAs($this->utilisateurRapport)->getJson('/api/rapports-analyses/types');

    $reponse->assertOk()->assertJsonPath('success', true);
    expect($reponse->json('types'))->toHaveCount(9)
        ->and($reponse->json('types.0.type'))->toBe('tresorerie')
        ->and($reponse->json('types.8.type'))->toBe('rendement_production');
});

it('génère les neuf rapports avec des identifiants UUID', function (): void {
    $this->actingAs($this->utilisateurRapport);

    foreach (RapportAnalysesService::TYPES as $type) {
        $reponse = $this->getJson('/api/rapports-analyses/'.$type.'?date_debut=2026-06-01&date_fin=2026-06-30');

        $reponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('type', $type)
            ->assertJsonPath('periode.debut', '2026-06-01')
            ->assertJsonPath('periode.fin', '2026-06-30');

        expect($reponse->json('resume'))->not->toBeEmpty()
            ->and($reponse->json('lignes'))->toBeArray();
    }
});

it('calcule les indicateurs clés de trésorerie et de créances', function (): void {
    $this->actingAs($this->utilisateurRapport);

    $tresorerie = $this->getJson('/api/rapports-analyses/tresorerie?date_debut=2026-06-01&date_fin=2026-06-30');
    $tresorerie->assertOk()
        ->assertJsonPath('resume.nombre_caisses', 2)
        ->assertJsonPath('resume.solde_caisses', 2500)
        ->assertJsonPath('resume.entrees', 500)
        ->assertJsonPath('resume.sorties', 200)
        ->assertJsonPath('resume.solde_banques', 5000);

    $creances = $this->getJson('/api/rapports-analyses/analyse_creances');
    $creances->assertOk()
        ->assertJsonPath('resume.nombre_creances', 2)
        ->assertJsonPath('resume.montant_restant', 900)
        ->assertJsonPath('resume.nombre_en_retard', 1);
});

it('filtre les mouvements de stock par agence UUID', function (): void {
    $reponse = $this->actingAs($this->utilisateurRapport)->getJson(
        '/api/rapports-analyses/mouvements_stock?agence_uuid='.RAPPORT_AGENCE_UUID
    );

    $reponse->assertOk()
        ->assertJsonPath('resume.nombre_mouvements', 1)
        ->assertJsonPath('resume.valeur_entrees', 20)
        ->assertJsonPath('lignes.0.numero', 'MS-1');
});

it('calcule le rendement de production à partir des UUID', function (): void {
    $reponse = $this->actingAs($this->utilisateurRapport)->getJson('/api/rapports-analyses/rendement_production');

    $reponse->assertOk()
        ->assertJsonPath('resume.nombre_ordres', 2)
        ->assertJsonPath('resume.quantite_prevue', 150)
        ->assertJsonPath('resume.quantite_produite', 130)
        ->assertJsonPath('resume.quantite_conforme', 126)
        ->assertJsonPath('resume.quantite_defectueuse', 4);

    expect((float) $reponse->json('resume.taux_realisation'))->toBe(86.67);
});

it('rejette un type de rapport inconnu', function (): void {
    $this->actingAs($this->utilisateurRapport)
        ->getJson('/api/rapports-analyses/inconnu')
        ->assertNotFound();
});

it('transmet les filtres UUID du chiffre d’affaires au service', function (): void {
    $filtresRecus = null;
    $service = Mockery::mock(ChiffreAffaireAnalyseService::class);
    $service->shouldReceive('analyser')
        ->once()
        ->andReturnUsing(function (array $filtres) use (&$filtresRecus): array {
            $filtresRecus = $filtres;

            return [
                'periode' => ['debut' => '2026-06-01', 'fin' => '2026-06-30'],
                'kpis' => [],
            ];
        });
    app()->instance(ChiffreAffaireAnalyseService::class, $service);

    $this->actingAs($this->utilisateurRapport)->getJson('/rapports/chiffre-affaire/analyse?'
        .'agence_uuid='.RAPPORT_AGENCE_UUID
        .'&commercial_uuid='.RAPPORT_COMMERCIAL_UUID
        .'&vendeur_uuid='.RAPPORT_VENDEUR_UUID
        .'&client_uuid='.RAPPORT_CLIENT_UUID
        .'&categorie_uuid='.RAPPORT_CATEGORIE_UUID
        .'&produit_uuid='.RAPPORT_ARTICLE_UUID)
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($filtresRecus)
        ->toHaveKey('agence_id', '1')
        ->toHaveKey('commercial_id', '1')
        ->toHaveKey('vendeur_id', '1')
        ->toHaveKey('client_id', '1')
        ->toHaveKey('categorie_id', '1')
        ->toHaveKey('produit_id', '1');
});
