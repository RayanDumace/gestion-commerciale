<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\EntreeStock;
use App\Models\LigneEntreeStock;
use App\Models\LigneSortieStock;
use App\Models\MouvementStock;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');

    creerSchemaStockEndpoints();
});

function creerSchemaStockEndpoints(): void
{
    $tables = [
        'lignes_avoirs', 'avoirs', 'ligne_facture_vente_directs', 'facture_vente_directs',
        'stocks_par_agence', 'lignes_sorties_stock', 'sorties_stock',
        'lignes_entree_stock', 'entrees_stock', 'mouvements_stock',
        'activity_logs',
        'user_roles', 'roles', 'users', 'articles', 'categorie_articles', 'agences',
        'parametre_societes',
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
        $table->string('logo_path')->nullable();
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
        $table->foreignId('categorie_id')->nullable();
        $table->string('unite')->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('prix_vente_ht', 12, 2)->nullable();
        $table->boolean('actif')->default(true);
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
        $table->foreignId('user_id');
        $table->foreignId('role_id');
        $table->unsignedBigInteger('assigned_by')->nullable();
        $table->timestamp('assigned_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->boolean('is_active')->default(true);
        $table->text('metadata')->nullable();
        $table->timestamps();
    });

    Schema::create('mouvements_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('type');
        $table->date('date');
        $table->string('numero');
        $table->foreignId('article_id');
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->integer('quantite');
        $table->decimal('prix_unitaire', 10, 2)->nullable();
        $table->decimal('montant_total_ht', 12, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('entrees_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('numero')->unique();
        $table->date('date_entree');
        $table->string('motif');
        $table->string('document_source')->nullable();
        $table->foreignId('entrepot_id');
        $table->text('commentaire')->nullable();
        $table->string('statut')->default('en_attente');
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->unsignedBigInteger('cree_par')->nullable();
        $table->unsignedBigInteger('modifie_par')->nullable();
        $table->unsignedBigInteger('supprime_par')->nullable();
        $table->timestamp('supprime_le')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('lignes_entree_stock', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('entree_stock_id');
        $table->foreignId('article_id');
        $table->unsignedBigInteger('categorie_id')->nullable();
        $table->unsignedBigInteger('entrepot_id')->nullable();
        $table->unsignedBigInteger('production_id')->nullable();
        $table->decimal('quantite', 12, 2);
        $table->string('unite')->nullable();
        $table->string('type_saisie')->nullable();
        $table->decimal('multiplicateur', 12, 4)->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('montant_total_ht', 14, 2)->nullable();
        $table->date('date_peremption')->nullable();
        $table->timestamps();
    });

    Schema::create('sorties_stock', function (Blueprint $table): void {
        $table->id();
        $table->string('numero')->unique();
        $table->date('date_sortie');
        $table->string('motif');
        $table->foreignId('entrepot_id');
        $table->unsignedBigInteger('entrepot_destination')->nullable();
        $table->string('client')->nullable();
        $table->text('commentaire')->nullable();
        $table->string('statut')->default('en_attente');
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->unsignedBigInteger('cree_par')->nullable();
        $table->unsignedBigInteger('modifie_par')->nullable();
        $table->unsignedBigInteger('supprime_par')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_sorties_stock', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('sortie_stock_id');
        $table->foreignId('article_id');
        $table->integer('quantite');
        $table->timestamps();
    });

    Schema::create('stocks_par_agence', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('article_id');
        $table->foreignId('entrepot_id');
        $table->decimal('stock_actuel', 12, 3)->default(0);
        $table->decimal('stock_min', 12, 3)->default(0);
        $table->decimal('stock_max', 12, 3)->default(0);
        $table->decimal('seuil_alerte', 12, 3)->default(0);
        $table->timestamps();
    });

    Schema::create('facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->string('code_facture')->nullable();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->string('statut')->nullable();
        $table->date('date_facture')->nullable();
        $table->timestamps();
    });

    Schema::create('ligne_facture_vente_directs', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('facture_vente_direct_id');
        $table->foreignId('article_id');
        $table->decimal('quantite', 12, 2);
        $table->timestamps();
    });

    Schema::create('avoirs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('facture_reference')->nullable();
        $table->string('facture_type')->nullable();
        $table->string('statut')->nullable();
        $table->string('motif')->nullable();
        $table->date('date_avoir')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_avoirs', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('avoir_id');
        $table->foreignId('article_id');
        $table->string('conditionnement')->nullable();
        $table->string('conditionnement_libelle')->nullable();
        $table->decimal('quantite_avoir', 12, 2)->default(0);
        $table->string('type_saisie_retour')->nullable();
        $table->decimal('multiplicateur_retour', 12, 4)->default(1);
        $table->decimal('prix_unitaire', 12, 2)->nullable();
        $table->decimal('montant_ht', 12, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('factures', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('agence_id')->nullable();
        $table->timestamps();
    });
}

function creerUtilisateurStockEndpoints(): User
{
    return User::withoutEvents(fn (): User => User::query()->forceCreate([
        'name' => 'Utilisateur Stock',
        'email' => 'stock-'.uniqid().'@example.com',
        'password' => bcrypt('password'),
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]));
}

function creerAgenceStockEndpoints(string $libelle): Agence
{
    return Agence::query()->forceCreate([
        'identifiant' => strtoupper(substr(uniqid(), -6)),
        'libelle' => $libelle,
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => $libelle,
        'tel_1' => '600000000',
        'responsable' => 'Responsable test',
        'type_agence' => 'entrepot',
        'statut' => 'active',
        'is_active' => true,
    ]);
}

function creerArticleStockEndpoints(): Article
{
    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-'.strtoupper(uniqid()),
        'libelle' => 'Catégorie test',
        'conditionnement' => null,
        'actif' => true,
    ]);

    return Article::query()->create([
        'code' => 'ART-'.strtoupper(uniqid()),
        'nom' => 'Article test',
        'categorie_id' => $categorie->id,
        'unite' => 'pièce',
        'prix_achat' => 100,
        'prix_vente_ht' => 150,
        'actif' => true,
    ]);
}

it('pagine les mouvements de stock et renvoie les statistiques et soldes côté serveur', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt mouvements');
    $article = creerArticleStockEndpoints();

    $premier = MouvementStock::query()->forceCreate([
        'type' => 'entrée',
        'date' => '2026-01-01',
        'numero' => 'MVT-001',
        'article_id' => $article->id,
        'agence_id' => $agence->id,
        'quantite' => 10,
        'prix_unitaire' => 100,
        'montant_total_ht' => 1000,
        'created_at' => '2026-01-01 08:00:00',
        'updated_at' => '2026-01-01 08:00:00',
    ]);

    $deuxieme = MouvementStock::query()->forceCreate([
        'type' => 'entrée',
        'date' => '2026-01-02',
        'numero' => 'MVT-002',
        'article_id' => $article->id,
        'agence_id' => $agence->id,
        'quantite' => 5,
        'prix_unitaire' => 100,
        'montant_total_ht' => 500,
        'created_at' => '2026-01-02 08:00:00',
        'updated_at' => '2026-01-02 08:00:00',
    ]);

    $troisieme = MouvementStock::query()->forceCreate([
        'type' => 'sortie',
        'date' => '2026-01-03',
        'numero' => 'MVT-003',
        'article_id' => $article->id,
        'agence_id' => $agence->id,
        'quantite' => 3,
        'prix_unitaire' => 100,
        'montant_total_ht' => 300,
        'created_at' => '2026-01-03 08:00:00',
        'updated_at' => '2026-01-03 08:00:00',
    ]);

    $response = $this
        ->actingAs($utilisateur)
        ->getJson('/mouvements-stock?per_page=2&page=1&sort_by=date&sort_direction=desc');

    $response->assertOk()
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.from', 1)
        ->assertJsonPath('meta.to', 2)
        ->assertJsonPath('stats.total', 3)
        ->assertJsonPath('stats.entrees', 2)
        ->assertJsonPath('stats.sorties', 1)
        ->assertJsonPath('stats.articles_uniques', 1)
        ->assertJsonPath('stats.qte_entrees', 15)
        ->assertJsonPath('stats.qte_sorties', 3)
        ->assertJsonCount(2, 'data');

    $data = $response->json('data');

    expect($data[0]['id'])->toBe('m_'.$troisieme->id)
        ->and($data[0]['type'])->toBe('sortie')
        ->and((float) $data[0]['solde'])->toBe(12.0)
        ->and($data[1]['id'])->toBe('m_'.$deuxieme->id)
        ->and((float) $data[1]['solde'])->toBe(15.0)
        ->and($data[0]['article']['id'])->toBe($article->id)
        ->and($data[0]['article'])->toHaveKeys(['id', 'nom', 'categorie', 'conditionnement_nom'])
        ->and($data[0]['entrepot']['id'])->toBe($agence->id)
        ->and($data[0]['entrepot_id'])->toBe($agence->id);

    expect($data)->not->toContain($premier->id);

    $this
        ->actingAs($utilisateur)
        ->getJson('/mouvements-stock')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 3);
});

it('renvoie des payloads légers pour les entrées de stock', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt entrées');
    $article = creerArticleStockEndpoints();

    $entree = EntreeStock::query()->forceCreate([
        'numero' => 'ES-001',
        'date_entree' => '2026-02-01',
        'motif' => 'Achat Fournisseur',
        'entrepot_id' => $agence->id,
        'statut' => 'validee',
        'cree_par' => $utilisateur->id,
    ]);

    LigneEntreeStock::query()->forceCreate([
        'entree_stock_id' => $entree->id,
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'quantite' => 12,
        'unite' => 'pièce',
        'type_saisie' => 'piece',
        'multiplicateur' => 1,
        'prix_achat' => 100,
        'montant_total_ht' => 1200,
    ]);

    $response = $this
        ->actingAs($utilisateur)
        ->getJson('/entrees-stock');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('stats.total', 1)
        ->assertJsonPath('stats.total_lignes', 1)
        ->assertJsonPath('stats.quantite_totale', 12)
        ->assertJsonPath('stats.articles_uniques', 1)
        ->assertJsonPath('stats.en_attente', 0)
        ->assertJsonPath('stats.validees', 1);

    $payload = $response->json('data.0');

    expect($payload)->toHaveKeys(['lignes', 'entrepot', 'createur_utilisateur', 'modificateur_utilisateur', 'suppresseur_utilisateur', 'valideur'])
        ->and($payload['lignes'])->toHaveCount(1)
        ->and($payload['lignes'][0])->toHaveKeys(['article', 'entrepot', 'type_saisie_effectif', 'quantite_affichee'])
        ->and($payload['lignes'][0]['article']['id'])->toBe($article->id)
        ->and($payload['lignes'][0]['article'])->toHaveKeys(['categorie', 'conditionnement_nom', 'conditionnement_libelle'])
        ->and($payload['lignes'][0]['entrepot']['id'])->toBe($agence->id)
        ->and($payload['entrepot']['id'])->toBe($agence->id)
        ->and($payload['createur_utilisateur']['id'])->toBe($utilisateur->id);
});

it('renvoie des payloads légers pour les sorties de stock', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt sorties');
    $destination = creerAgenceStockEndpoints('Entrepôt destination');
    $article = creerArticleStockEndpoints();

    $sortie = SortieStock::query()->forceCreate([
        'numero' => 'SS-001',
        'date_sortie' => '2026-03-01',
        'motif' => 'Transfert',
        'entrepot_id' => $agence->id,
        'entrepot_destination' => $destination->id,
        'statut' => 'validee',
        'cree_par' => $utilisateur->id,
    ]);

    LigneSortieStock::query()->forceCreate([
        'sortie_stock_id' => $sortie->id,
        'article_id' => $article->id,
        'quantite' => 4,
    ]);

    $response = $this
        ->actingAs($utilisateur)
        ->getJson('/sorties-stock');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('stats.total', 1)
        ->assertJsonPath('stats.total_lignes', 1)
        ->assertJsonPath('stats.quantite_totale', 4)
        ->assertJsonPath('stats.articles_uniques', 1)
        ->assertJsonPath('stats.en_attente', 0)
        ->assertJsonPath('stats.validees', 1);

    $payload = $response->json('data.0');

    expect($payload)->toHaveKeys(['lignes', 'entrepot', 'entrepot_destination', 'createur_utilisateur', 'motif_specific_info'])
        ->and($payload['lignes'])->toHaveCount(1)
        ->and($payload['lignes'][0]['article']['id'])->toBe($article->id)
        ->and($payload['lignes'][0]['article'])->toHaveKeys(['categorie', 'conditionnement_nom'])
        ->and($payload['entrepot']['id'])->toBe($agence->id)
        ->and($payload['entrepot_destination']['id'])->toBe($destination->id)
        ->and($payload['createur_utilisateur']['id'])->toBe($utilisateur->id);
});

it('pagine, filtre et trie les entrées de stock côté serveur', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt pagination entrées');
    $article = creerArticleStockEndpoints();

    foreach (range(1, 12) as $index) {
        $entree = EntreeStock::query()->forceCreate([
            'numero' => 'ES-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'date_entree' => '2026-04-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'motif' => 'Achat Fournisseur',
            'entrepot_id' => $agence->id,
            'statut' => $index % 2 === 0 ? 'en_attente' : 'validee',
            'cree_par' => $utilisateur->id,
        ]);

        LigneEntreeStock::query()->forceCreate([
            'entree_stock_id' => $entree->id,
            'article_id' => $article->id,
            'entrepot_id' => $agence->id,
            'quantite' => 2,
            'unite' => 'pièce',
            'type_saisie' => 'piece',
            'multiplicateur' => 1,
            'prix_achat' => 100,
            'montant_total_ht' => 200,
        ]);
    }

    $premierePage = $this->actingAs($utilisateur)->getJson('/entrees-stock');

    $premierePage->assertOk()
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.from', 1)
        ->assertJsonPath('meta.to', 10)
        ->assertJsonPath('stats.total', 12)
        ->assertJsonPath('stats.total_lignes', 12)
        ->assertJsonPath('stats.quantite_totale', 24)
        ->assertJsonPath('stats.articles_uniques', 1)
        ->assertJsonCount(10, 'data');

    $this->actingAs($utilisateur)
        ->getJson('/entrees-stock?page=2')
        ->assertOk()
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.from', 11)
        ->assertJsonPath('meta.to', 12)
        ->assertJsonCount(2, 'data');

    $filtrees = $this->actingAs($utilisateur)->getJson('/entrees-stock?statut=en_attente&per_page=100');

    $filtrees->assertOk()
        ->assertJsonPath('meta.total', 6)
        ->assertJsonPath('stats.total', 6)
        ->assertJsonPath('stats.en_attente', 6)
        ->assertJsonCount(6, 'data');

    foreach ($filtrees->json('data') as $entree) {
        expect($entree['statut'])->toBe('en_attente');
    }

    $recherche = $this->actingAs($utilisateur)->getJson('/entrees-stock?recherche=ES-003');

    $recherche->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonCount(1, 'data');

    $triees = $this->actingAs($utilisateur)->getJson('/entrees-stock?sort_by=numero&sort_direction=asc&per_page=3');

    $triees->assertOk()->assertJsonCount(3, 'data');
    expect($triees->json('data.0.numero'))->toBe('ES-001')
        ->and($triees->json('data.1.numero'))->toBe('ES-002')
        ->and($triees->json('data.2.numero'))->toBe('ES-003');
});

it('pagine, filtre et trie les sorties de stock côté serveur', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt pagination sorties');
    $article = creerArticleStockEndpoints();

    foreach (range(1, 12) as $index) {
        $sortie = SortieStock::query()->forceCreate([
            'numero' => 'SS-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'date_sortie' => '2026-05-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'motif' => $index % 2 === 0 ? 'Transfert' : 'Usage interne',
            'entrepot_id' => $agence->id,
            'statut' => $index % 2 === 0 ? 'en_attente' : 'validee',
            'cree_par' => $utilisateur->id,
        ]);

        LigneSortieStock::query()->forceCreate([
            'sortie_stock_id' => $sortie->id,
            'article_id' => $article->id,
            'quantite' => $index,
        ]);
    }

    $premierePage = $this->actingAs($utilisateur)->getJson('/sorties-stock');

    $premierePage->assertOk()
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.from', 1)
        ->assertJsonPath('meta.to', 10)
        ->assertJsonPath('stats.total', 12)
        ->assertJsonPath('stats.total_lignes', 12)
        ->assertJsonPath('stats.quantite_totale', 78)
        ->assertJsonPath('stats.articles_uniques', 1)
        ->assertJsonCount(10, 'data');

    $this->actingAs($utilisateur)
        ->getJson('/sorties-stock?page=2')
        ->assertOk()
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonCount(2, 'data');

    $filtrees = $this->actingAs($utilisateur)->getJson('/sorties-stock?motif=Transfert&per_page=100');

    $filtrees->assertOk()
        ->assertJsonPath('meta.total', 6)
        ->assertJsonPath('stats.total', 6)
        ->assertJsonCount(6, 'data');

    foreach ($filtrees->json('data') as $sortie) {
        expect($sortie['motif'])->toBe('Transfert');
    }

    $triees = $this->actingAs($utilisateur)->getJson('/sorties-stock?sort_by=quantite&sort_direction=desc&per_page=3');

    $triees->assertOk()->assertJsonCount(3, 'data');
    expect($triees->json('data.0.numero'))->toBe('SS-012')
        ->and($triees->json('data.1.numero'))->toBe('SS-011')
        ->and($triees->json('data.2.numero'))->toBe('SS-010');
});

it('renvoie les stocks de toutes les agences pour un article sans requête par article', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt principal');
    $agenceSecondaire = creerAgenceStockEndpoints('Entrepôt secondaire');
    $article = creerArticleStockEndpoints();

    StockParEntrepot::query()->create([
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 15,
        'stock_min' => 0,
        'stock_max' => 100,
        'seuil_alerte' => 0,
    ]);

    StockParEntrepot::query()->create([
        'article_id' => $article->id,
        'entrepot_id' => $agenceSecondaire->id,
        'stock_actuel' => 7,
        'stock_min' => 0,
        'stock_max' => 100,
        'seuil_alerte' => 0,
    ]);

    $response = $this
        ->actingAs($utilisateur)
        ->getJson('/stock-par-agence/'.$agence->id.'/articles');

    $response->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $article->id)
        ->assertJsonPath('0.conditionnement_nom', 'Pack')
        ->assertJsonPath('0.conditionnement_libelle', 'Pack')
        ->assertJsonPath('0.conditionnement_multiplicateur', 1)
        ->assertJsonPath('0.sous_conditionnement_nom', null)
        ->assertJsonPath('0.sous_conditionnement_libelle', null)
        ->assertJsonPath('0.sous_conditionnement_multiplicateur', null)
        ->assertJsonCount(2, '0.stocks_par_agence');

    $stocksParAgence = collect($response->json('0.stocks_par_agence'))->keyBy('agence_id');

    expect((float) $stocksParAgence[$agence->id]['stock'])->toBe(15.0)
        ->and((float) $stocksParAgence[$agenceSecondaire->id]['stock'])->toBe(7.0)
        ->and($stocksParAgence[$agenceSecondaire->id]['agence_nom'])->toBe('Entrepôt secondaire');
});

it('calcule le stock historique avec des agrégats groupés par article et entrepôt', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt historique');
    $article = creerArticleStockEndpoints();

    StockParEntrepot::query()->create([
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 99,
        'stock_min' => 0,
        'stock_max' => 100,
        'seuil_alerte' => 0,
    ]);

    $entree = EntreeStock::query()->forceCreate([
        'numero' => 'ES-HIST-001',
        'date_entree' => '2026-01-10',
        'motif' => 'Achat Fournisseur',
        'entrepot_id' => $agence->id,
        'statut' => 'validee',
    ]);

    LigneEntreeStock::query()->forceCreate([
        'entree_stock_id' => $entree->id,
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'quantite' => 8,
        'unite' => 'pièce',
        'type_saisie' => 'piece',
        'multiplicateur' => 1,
    ]);

    $sortie = SortieStock::query()->forceCreate([
        'numero' => 'SS-HIST-001',
        'date_sortie' => '2026-01-12',
        'motif' => 'Transfert',
        'entrepot_id' => $agence->id,
        'statut' => 'validee',
    ]);

    LigneSortieStock::query()->forceCreate([
        'sortie_stock_id' => $sortie->id,
        'article_id' => $article->id,
        'quantite' => 3,
    ]);

    $response = $this
        ->actingAs($utilisateur)
        ->getJson('/api/stocks-par-entrepot?date_reference=2026-01-15');

    $response->assertOk()->assertJsonCount(1);

    $payload = $response->json('0');

    expect((float) $payload['stock_actuel'])->toBe(5.0)
        ->and($payload['article']['id'])->toBe($article->id)
        ->and($payload['entrepot']['id'])->toBe($agence->id)
        ->and((float) $payload['decomposition_stock']['total_pieces'])->toBe(5.0);
});

it('supprime une entrée en attente sans écrire un statut non prévu par la base', function (): void {
    $utilisateur = creerUtilisateurStockEndpoints();
    $agence = creerAgenceStockEndpoints('Entrepôt suppression');
    $article = creerArticleStockEndpoints();

    $entree = EntreeStock::query()->forceCreate([
        'numero' => 'ES-SUP-001',
        'date_entree' => '2026-01-10',
        'motif' => 'Achat Fournisseur',
        'entrepot_id' => $agence->id,
        'statut' => 'en_attente',
    ]);

    $ligne = LigneEntreeStock::query()->forceCreate([
        'entree_stock_id' => $entree->id,
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'quantite' => 8,
        'unite' => 'pièce',
        'type_saisie' => 'piece',
        'multiplicateur' => 1,
    ]);

    $this->actingAs($utilisateur)
        ->deleteJson('/entrees-stock/'.$entree->id)
        ->assertNoContent();

    $entreeSupprimee = EntreeStock::withTrashed()->findOrFail($entree->id);

    expect($entreeSupprimee->trashed())->toBeTrue()
        ->and($entreeSupprimee->statut)->toBe('en_attente')
        ->and($entreeSupprimee->supprime_par)->toBe($utilisateur->id)
        ->and(LigneEntreeStock::query()->find($ligne->id))->toBeNull();
});
