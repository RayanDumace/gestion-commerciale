<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AvoirController;
use App\Http\Controllers\CategorieArticleController;
use App\Http\Controllers\ChiffresAffairesController;
use App\Http\Controllers\MarchandiseController;
use App\Http\Controllers\StockParEntrepotController;
use App\Models\FactureVenteDirect;
use App\Models\User;
use App\Models\Vendeur;
use App\Services\CommissionService;
use App\Services\PerformanceVentesService;
use App\Services\RapportAnalysesService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function creerSchemaRequetesBrutesUuid(): void
{
    foreach ([
        'user_permissions', 'role_permissions', 'user_roles', 'permissions', 'roles', 'users',
        'ligne_facture_vente_directs', 'facture_vente_directs', 'factures', 'paiements', 'avoirs',
        'activity_logs', 'sync_outbox', 'sync_tombstones', 'stocks_par_agence', 'mouvements_stock',
        'entrees_stock', 'sorties_stock',
        'articles', 'categorie_articles', 'categories_mp', 'categorie_marchandises', 'marchandises',
        'vendeurs', 'commerciaux', 'clients', 'agences', 'parametre_societes',
        'comptes_standards', 'plans_comptables_standards',
    ] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('parametre_societes', function (Blueprint $table): void {
        $table->id();
        $table->boolean('afficher_agences_construction')->default(false);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('name')->nullable();
        $table->string('email')->nullable();
        $table->timestamps();
    });

    foreach (['roles', 'permissions'] as $table) {
        Schema::create($table, function (Blueprint $blueprint): void {
            $blueprint->id();
            $blueprint->string('uuid')->nullable();
            $blueprint->string('name')->nullable();
            $blueprint->timestamps();
        });
    }

    foreach (['user_roles' => ['user', 'role'], 'role_permissions' => ['role', 'permission'], 'user_permissions' => ['user', 'permission']] as $table => $keys) {
        Schema::create($table, function (Blueprint $blueprint) use ($keys, $table): void {
            $blueprint->id();
            foreach ($keys as $key) {
                $blueprint->string($key.'_uuid')->nullable();
            }
            if ($table === 'user_roles') {
                $blueprint->string('assigned_by_uuid')->nullable();
                $blueprint->timestamp('assigned_at')->nullable();
                $blueprint->timestamp('expires_at')->nullable();
                $blueprint->boolean('is_active')->default(true);
                $blueprint->text('metadata')->nullable();
            }
            $blueprint->timestamps();
        });
    }

    Schema::create('activity_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
        $table->string('user_uuid')->nullable();
        $table->string('action')->nullable();
        $table->string('model_type')->nullable();
        $table->unsignedBigInteger('model_id')->nullable();
        $table->string('resource')->nullable();
        $table->text('description')->nullable();
        $table->text('properties')->nullable();
        $table->string('ip_address')->nullable();
        $table->string('user_agent')->nullable();
        $table->string('route')->nullable();
        $table->string('method')->nullable();
        $table->timestamp('performed_at')->nullable();
        $table->timestamps();
    });

    Schema::create('sync_outbox', function (Blueprint $table): void {
        $table->id();
        $table->string('table_name')->index();
        $table->string('record_uuid')->index();
        $table->string('operation', 20);
        $table->json('payload')->nullable();
        $table->timestamp('occurred_at')->index();
        $table->timestamp('synced_at')->nullable();
        $table->unsignedInteger('attempts')->default(0);
        $table->text('last_error')->nullable();
        $table->timestamps();
    });

    Schema::create('sync_tombstones', function (Blueprint $table): void {
        $table->id();
        $table->string('table_name')->index();
        $table->string('record_uuid')->index();
        $table->timestamp('deleted_at')->index();
        $table->timestamp('synced_at')->nullable();
        $table->timestamps();
    });

    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('libelle')->nullable();
        $table->string('statut')->default('active');
        $table->timestamps();
    });

    Schema::create('clients', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->timestamps();
    });

    Schema::create('commerciaux', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom')->nullable();
        $table->string('prenom')->nullable();
        $table->decimal('commission_base', 8, 2)->default(0);
        $table->decimal('commission_supplementaire', 8, 2)->default(0);
        $table->decimal('objectif_mensuel', 14, 2)->default(0);
        $table->decimal('objectif_annuel', 14, 2)->default(0);
        $table->string('code')->nullable();
        $table->string('statut')->default('actif');
        $table->timestamps();
    });

    Schema::create('vendeurs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->string('prenom')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->date('date_embauche')->nullable();
        $table->decimal('chiffre_affaires_actuel', 14, 2)->default(0);
        $table->decimal('commission_base', 8, 2)->default(0);
        $table->decimal('commission_supplementaire', 8, 2)->default(0);
        $table->decimal('objectif_mensuel', 14, 2)->default(0);
        $table->decimal('objectif_annuel', 14, 2)->default(0);
        $table->string('statut')->default('actif');
        $table->timestamps();
    });

    Schema::create('categorie_articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
        $table->string('libelle')->nullable();
        $table->string('description')->nullable();
        $table->string('categorie_parente_uuid')->nullable();
        $table->string('responsable_uuid')->nullable();
        $table->string('conditionnement')->nullable();
        $table->string('type_element')->nullable();
        $table->boolean('actif')->default(true);
        $table->boolean('synchronisation_erp')->default(false);
        $table->decimal('seuil_alerte', 14, 2)->default(0);
        $table->timestamps();
    });

    foreach (['categories_mp', 'categorie_marchandises'] as $table) {
        Schema::create($table, function (Blueprint $blueprint): void {
            $blueprint->id();
            $blueprint->string('uuid')->nullable();
            $blueprint->string('libelle')->nullable();
            $blueprint->timestamps();
        });
    }

    Schema::create('articles', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->string('categorie_uuid')->nullable();
        $table->string('categorie_mp_uuid')->nullable();
        $table->string('responsable_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->string('type')->default('marchandise');
        $table->boolean('actif')->default(true);
        $table->decimal('prix_detailant', 14, 2)->default(0);
        $table->decimal('prix_achat', 14, 2)->default(0);
        $table->decimal('stock_actuel', 14, 2)->default(0);
        $table->decimal('stock_min', 14, 2)->default(0);
        $table->decimal('stock_max', 14, 2)->default(0);
        $table->decimal('seuil_alerte', 14, 2)->default(0);
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->timestamps();
    });

    Schema::create('marchandises', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('libelle')->nullable();
        $table->string('code')->nullable();
        $table->string('description')->nullable();
        $table->string('categorie_uuid')->nullable();
        $table->string('responsable_uuid')->nullable();
        $table->boolean('actif')->default(true);
        $table->decimal('stock_actuel', 14, 2)->default(0);
        $table->decimal('seuil_alerte', 14, 2)->default(0);
        $table->decimal('prix_achat_moyen', 14, 2)->default(0);
        $table->string('niveau_criticite')->nullable();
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
        $table->string('acheteur')->nullable();
        $table->string('mode_paiement')->nullable();
        $table->string('statut')->nullable();
        $table->string('type_document')->nullable();
        $table->string('source_bordereau_uuid')->nullable();
        $table->decimal('montant_ht', 14, 2)->default(0);
        $table->decimal('total_ht', 14, 2)->default(0);
        $table->decimal('montant_tva', 14, 2)->default(0);
        $table->decimal('montant_precompte', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
        $table->decimal('total_ttc', 14, 2)->default(0);
        $table->decimal('acompte', 14, 2)->default(0);
        $table->decimal('avance', 14, 2)->default(0);
        $table->timestamps();
    };

    Schema::create('facture_vente_directs', $colonnesFacture);
    Schema::create('factures', $colonnesFacture);

    Schema::create('ligne_facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('facture_vente_direct_uuid')->nullable();
        $table->string('article_uuid')->nullable();
        $table->decimal('quantite', 14, 2)->default(0);
        $table->decimal('prix_vente_ht', 14, 2)->default(0);
        $table->decimal('tva', 8, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('paiements', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('facture_vente_direct_uuid')->nullable();
        $table->string('facture_uuid')->nullable();
        $table->decimal('montant', 14, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('facture_type')->nullable();
        $table->string('statut')->nullable();
        $table->string('code_avoir')->nullable();
        $table->date('date_avoir')->nullable();
        $table->string('client_uuid')->nullable();
        $table->string('facture_reference')->nullable();
        $table->decimal('montant_ht', 14, 2)->default(0);
        $table->decimal('montant_tva', 14, 2)->default(0);
        $table->decimal('montant_precompte', 14, 2)->default(0);
        $table->decimal('montant_ttc', 14, 2)->default(0);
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
        $table->string('article_uuid')->nullable();
        $table->string('agence_uuid')->nullable();
        $table->string('type')->nullable();
        $table->date('date')->nullable();
        $table->string('numero')->nullable();
        $table->decimal('quantite', 14, 2)->default(0);
        $table->decimal('prix_unitaire', 14, 2)->default(0);
        $table->decimal('montant_total_ht', 14, 2)->default(0);
        $table->timestamps();
    });

    foreach (['entrees_stock', 'sorties_stock'] as $table) {
        Schema::create($table, function (Blueprint $blueprint): void {
            $blueprint->id();
            $blueprint->string('uuid')->nullable();
            $blueprint->string('entrepot_uuid')->nullable();
            $blueprint->string('entrepot_source_uuid')->nullable();
            $blueprint->string('entrepot_destination_uuid')->nullable();
            $blueprint->string('motif')->nullable();
            $blueprint->date('date_transfert')->nullable();
            $blueprint->string('responsable_transfert')->nullable();
            $blueprint->string('statut')->nullable();
            $blueprint->timestamps();
        });
    }

    Schema::create('plans_comptables_standards', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('code')->nullable();
        $table->string('nom')->nullable();
        $table->boolean('actif')->default(false);
        $table->timestamps();
    });

    Schema::create('comptes_standards', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('plan_standard_uuid')->nullable();
        $table->string('numero')->nullable();
        $table->string('libelle')->nullable();
        $table->string('type')->nullable();
        $table->integer('niveau')->default(3);
        $table->boolean('collectif')->default(false);
        $table->boolean('obligatoire')->default(true);
        $table->string('parent_numero')->nullable();
        $table->timestamps();
    });
}

function peuplerDonneesRequetesBrutesUuid(): array
{
    DB::table('parametre_societes')->insert([
        'afficher_agences_construction' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $identifiants = [
        'agence' => (string) Str::uuid(),
        'client' => (string) Str::uuid(),
        'commercial' => (string) Str::uuid(),
        'vendeur' => (string) Str::uuid(),
        'categorie' => (string) Str::uuid(),
        'article' => (string) Str::uuid(),
        'facture' => (string) Str::uuid(),
    ];

    foreach (['users', 'roles', 'permissions'] as $table) {
        DB::table($table)->insert([
            'id' => 1, 'uuid' => (string) Str::uuid(), 'name' => 'Test',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    DB::table('agences')->insert([
        'id' => 1, 'uuid' => $identifiants['agence'], 'libelle' => 'Agence UUID',
        'statut' => 'active', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('clients')->insert([
        'id' => 1, 'uuid' => $identifiants['client'], 'code' => 'CLI-1', 'nom' => 'Client UUID',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('commerciaux')->insert([
        'id' => 1, 'uuid' => $identifiants['commercial'], 'nom' => 'Commercial', 'prenom' => 'UUID',
        'commission_base' => 5, 'commission_supplementaire' => 2, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('vendeurs')->insert([
        'id' => 1, 'uuid' => $identifiants['vendeur'], 'code' => 'VEN-1',
        'nom' => 'Vendeur', 'prenom' => 'UUID', 'agence_uuid' => $identifiants['agence'],
        'date_embauche' => '2026-06-15 12:00:00', 'chiffre_affaires_actuel' => 1200,
        'commission_base' => 5, 'commission_supplementaire' => 2,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('categorie_articles')->insert([
        'id' => 1, 'uuid' => $identifiants['categorie'], 'code' => 'CAT-1', 'libelle' => 'Catégorie UUID',
        'actif' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('categories_mp')->insert([
        'id' => 1, 'uuid' => (string) Str::uuid(), 'libelle' => 'MP UUID',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('categorie_marchandises')->insert([
        'id' => 1, 'uuid' => (string) Str::uuid(), 'libelle' => 'Marchandise UUID',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('articles')->insert([
        'id' => 1, 'uuid' => $identifiants['article'], 'code' => 'ART-1', 'nom' => 'Article UUID',
        'categorie_uuid' => $identifiants['categorie'], 'type' => 'marchandise', 'actif' => true,
        'prix_detailant' => 1200, 'stock_actuel' => 10, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('marchandises')->insert([
        'id' => 1, 'uuid' => (string) Str::uuid(), 'libelle' => 'Marchandise', 'code' => 'MAR-1',
        'categorie_uuid' => $identifiants['categorie'], 'actif' => true, 'stock_actuel' => 10,
        'seuil_alerte' => 2, 'prix_achat_moyen' => 100, 'niveau_criticite' => 'faible',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $champsFacture = [
        'uuid' => $identifiants['facture'],
        'code_facture' => 'FACT-UUID-1',
        'date_facture' => '2026-06-15',
        'client_uuid' => $identifiants['client'],
        'agence_uuid' => $identifiants['agence'],
        'commercial_uuid' => $identifiants['commercial'],
        'vendeur_uuid' => $identifiants['vendeur'],
        'vendeur' => 'UUID Vendeur',
        'mode_paiement' => 'espece',
        'statut' => 'validee',
        'type_document' => 'facture',
        'source_bordereau_uuid' => (string) Str::uuid(),
        'montant_ht' => 1000,
        'total_ht' => 1000,
        'montant_tva' => 200,
        'montant_ttc' => 1200,
        'total_ttc' => 1200,
        'acompte' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ];
    DB::table('facture_vente_directs')->insert($champsFacture);
    DB::table('factures')->insert(array_merge($champsFacture, ['uuid' => (string) Str::uuid(), 'code_facture' => 'FACT-UUID-2']));

    DB::table('ligne_facture_vente_directs')->insert([
        'facture_vente_direct_uuid' => $identifiants['facture'],
        'article_uuid' => $identifiants['article'],
        'quantite' => 1,
        'prix_vente_ht' => 1000,
        'tva' => 20.0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('stocks_par_agence')->insert([
        'article_uuid' => $identifiants['article'],
        'entrepot_uuid' => $identifiants['agence'],
        'stock_actuel' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('plans_comptables_standards')->insert([
        'id' => 1, 'uuid' => (string) Str::uuid(), 'code' => 'OHADA',
        'nom' => 'Plan', 'actif' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    return $identifiants;
}

beforeEach(function (): void {
    creerSchemaRequetesBrutesUuid();
    $this->identifiants = peuplerDonneesRequetesBrutesUuid();
});

it('analyse le chiffre d affaires sur toutes les dimensions avec un schema uuid only', function (string $type): void {
    $controleur = new ChiffresAffairesController;
    $methode = new ReflectionMethod($controleur, 'analyserPar'.ucfirst($type));
    $methode->setAccessible(true);

    $resultats = $methode->invoke($controleur, FactureVenteDirect::query(), Request::create('/'));

    expect($resultats)->toHaveCount(1)
        ->and((float) $resultats->first()->montant_ht)->toBe(1000.0)
        ->and((int) $resultats->first()->nombre_ventes)->toBe(1);
})->with([
    'agence', 'commercial', 'vendeur', 'client', 'categorie', 'produit', 'modePaiement', 'statut',
]);

it('filtre les analyses par identifiants uuid', function (): void {
    $controleur = new ChiffresAffairesController;
    $methode = new ReflectionMethod($controleur, 'analyserParAgence');
    $methode->setAccessible(true);

    $requete = Request::create('/?agence_uuid='.$this->identifiants['agence']
       .'&client_id=1&commercial_id=1&categorie_id=1');

    $resultats = $methode->invoke($controleur, FactureVenteDirect::query(), $requete);

    expect($resultats)->toHaveCount(1)
        ->and((float) $resultats->first()->montant_ht)->toBe(1000.0);
});

it('calcule les commissions par agence avec la colonne uuid', function (): void {
    $resultats = app(CommissionService::class)->calculerCommissionsParAgence('2026-01-01', '2026-12-31');

    expect($resultats)->toHaveCount(1)
        ->and($resultats->first()['agence'])->toBe('Agence UUID')
        ->and($resultats->first()['nombre_vendeurs'])->toBe(1);
});

it('liste les meilleurs clients avec la colonne uuid', function (): void {
    $clients = Vendeur::findOrFail(1)->meilleursClients(10, '2026-01-01', '2026-12-31');

    expect($clients)->toHaveCount(1)
        ->and((float) $clients->first()->ca_total)->toBe(1200.0);
});

it('groupe les statistiques de marchandises par categorie uuid', function (): void {
    $reponse = (new MarchandiseController)->getStatistiques();
    $donnees = json_decode($reponse->getContent(), true, flags: JSON_THROW_ON_ERROR);

    expect($donnees['par_categorie'])->toHaveCount(1)
        ->and((int) $donnees['par_categorie'][0]['count'])->toBe(1);
});

it('calcule les statistiques des categories avec les colonnes uuid', function (): void {
    $reponse = (new CategorieArticleController)->index(Request::create('/?paginated=1'));
    $donnees = json_decode($reponse->getContent(), true, flags: JSON_THROW_ON_ERROR);

    expect($donnees['stats']['total'])->toBe(1)
        ->and($donnees['stats']['avec_articles'])->toBe(1)
        ->and($donnees['stats']['hierarchiques'])->toBe(0)
        ->and($donnees['stats']['avec_responsable'])->toBe(0);
});

it('resout la table de reference du filtre caissier uuid', function (): void {
    $methode = new ReflectionMethod(RapportAnalysesService::class, 'tableReference');
    $methode->setAccessible(true);

    expect($methode->invoke(app(RapportAnalysesService::class), 'caissier_uuid'))->toBe('caissiers')
        ->and($methode->invoke(app(RapportAnalysesService::class), 'vendeur_uuid'))->toBe('vendeurs');
});

it('filtre les ventes par vendeur uuid', function (): void {
    $ventes = app(PerformanceVentesService::class)->collecterVentes(
        Carbon\Carbon::parse('2026-06-01'),
        Carbon\Carbon::parse('2026-06-30'),
        'vendeur',
        1,
    );

    expect($ventes)->toHaveCount(2)
        ->and($ventes->pluck('vendeur_uuid')->unique()->all())->toBe([$this->identifiants['vendeur']]);
});

it('groupe les performances par identifiant uuid de vendeur', function (): void {
    $rapport = app(PerformanceVentesService::class)->performances('vendeur', [
        'date_debut' => '2026-06-01',
        'date_fin' => '2026-06-30',
    ]);

    expect($rapport['data'][0]['ca_total'])->toBe(2400.0)
        ->and($rapport['data'][0]['total_ventes'])->toBe(2);
});

it('filtre et charge les stocks des articles par colonnes uuid', function (): void {
    $donnees = (new ArticleController)->index(Request::create('/?categorie_uuid='.$this->identifiants['categorie'].'&with_stocks=1&entrepot_id=1'));
    $articles = json_decode($donnees->getContent(), true, flags: JSON_THROW_ON_ERROR);

    expect($articles)->toHaveCount(1)
        ->and((float) $articles[0]['stock_entrepot'])->toBe(10.0)
        ->and($articles[0]['stocksParEntrepot'])->toHaveCount(1);
});

it('filtre les articles d une categorie par uuid', function (): void {
    $donnees = (new ArticleController)->articlesByCategorie($this->identifiants['categorie'], Request::create('/'));
    $articles = json_decode($donnees->getContent(), true, flags: JSON_THROW_ON_ERROR);

    expect($articles['data'])->toHaveCount(1);
});

it('ignore les colonnes supprimees lors d un insert brut', function (): void {
    $payload = UuidForeignKeyResolver::pivotAttributes('mouvements_stock', [
        'article_id' => 1,
        'article_uuid' => $this->identifiants['article'],
        'agence_id' => 1,
        'agence_uuid' => $this->identifiants['agence'],
        'type' => 'entrée',
        'quantite' => 1,
    ]);

    expect($payload)->not->toHaveKey('article_id')
        ->and($payload)->not->toHaveKey('agence_id')
        ->and($payload['article_uuid'])->toBe($this->identifiants['article']);

    DB::table('mouvements_stock')->insert($payload);

    expect(DB::table('mouvements_stock')->count())->toBe(1);
});

it('resout les valeurs des contraintes uniques des pivots', function (): void {
    $controleur = new App\Http\Controllers\ImportController(app(App\Services\ImportCatalogService::class));
    $methode = new ReflectionMethod($controleur, 'valeurContraintePivot');
    $methode->setAccessible(true);

    $valeur = $methode->invoke($controleur, 'user_uuid', 'users', 1);

    expect(UuidForeignKeyResolver::isUuid($valeur))->toBeTrue()
        ->and($methode->invoke($controleur, 'user_id', 'users', 1))->toBe(1);
});

it('liste les factures d un client resolu par uuid', function (): void {
    $reponse = (new AvoirController)->facturesClient($this->identifiants['client']);
    $factures = json_decode($reponse->getContent(), true, flags: JSON_THROW_ON_ERROR);

    expect($factures)->toHaveCount(2)
        ->and($factures[0]['type'] ?? null)->not->toBeNull()
        ->and(array_column($factures, 'code_facture'))->toContain('FACT-UUID-1', 'FACT-UUID-2');
});

it('exporte les articles avec des filtres agence et categorie bruts', function (): void {
    Auth::login(User::query()->findOrFail(1));

    $reponse = (new ArticleController)->export(
        Request::create('/?agence_id=1&categorie_id=1'),
        'csv',
    );

    ob_start();
    $reponse->sendContent();
    $contenu = ob_get_clean();

    expect($reponse->getStatusCode())->toBe(200)
        ->and($reponse->headers->get('Content-Type'))->toContain('text/csv')
        ->and($contenu)->toContain('ART-1', 'Article UUID', 'Catégorie UUID');
});

it('exporte les stocks avec des filtres entrepot et categorie bruts', function (): void {
    Auth::login(User::query()->findOrFail(1));

    $reponse = (new StockParEntrepotController)->export(
        'csv',
        Request::create('/?entrepot_id=1&categorie_id=1'),
    );

    ob_start();
    $reponse->sendContent();
    $contenu = ob_get_clean();

    expect($reponse->getStatusCode())->toBe(200)
        ->and($reponse->headers->get('Content-Type'))->toContain('text/csv')
        ->and($contenu)->toContain('Agence UUID', 'Article UUID', 'Normal');
});
