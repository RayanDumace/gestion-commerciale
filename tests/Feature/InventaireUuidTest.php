<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\EntreeStock;
use App\Models\Inventaire;
use App\Models\LigneEntreeStock;
use App\Models\LigneInventaire;
use App\Models\LigneSortieStock;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

function creerSchemaInventaire(bool $avecUuid): void
{
    foreach ([
        'ligne_inventaires', 'inventaires', 'lignes_sorties_stock', 'sorties_stock',
        'lignes_entree_stock', 'entrees_stock', 'stocks_par_agence',
        'user_roles', 'roles', 'users', 'articles', 'categorie_articles', 'agences',
        'sync_outbox', 'activity_logs',
    ] as $table) {
        Schema::dropIfExists($table);
    }

    foreach ([
        Agence::class, Article::class, CategorieArticle::class, EntreeStock::class,
        Inventaire::class, LigneEntreeStock::class, LigneInventaire::class,
        LigneSortieStock::class, SortieStock::class, StockParEntrepot::class,
    ] as $modelClass) {
        $modelClass::flushUuidForeignKeyColumnCache();
    }

    Schema::create('sync_outbox', function (Blueprint $table): void {
        $table->id();
        $table->string('table_name')->index();
        $table->string('record_uuid')->index();
        $table->string('operation', 20);
        $table->json('payload')->nullable();
        $table->timestamp('occurred_at')->index();
        $table->timestamp('synced_at')->nullable()->index();
        $table->unsignedInteger('attempts')->default(0);
        $table->text('last_error')->nullable();
        $table->timestamps();
    });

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

    Schema::create('agences', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        if ($avecUuid) {
            $table->uuid('uuid')->nullable();
        }
        $table->string('identifiant')->nullable();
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

    Schema::create('categorie_articles', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        if ($avecUuid) {
            $table->uuid('uuid')->nullable();
        }
        $table->string('code')->unique();
        $table->string('libelle')->nullable();
        $table->timestamps();
    });

    Schema::create('articles', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        if ($avecUuid) {
            $table->uuid('uuid')->nullable();
            $table->uuid('categorie_uuid')->nullable();
        }
        $table->string('code')->unique();
        $table->string('nom');
        $table->unsignedBigInteger('categorie_id')->nullable();
        $table->string('unite')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('prix_vente_ht', 12, 2)->nullable();
        $table->decimal('stock_actuel', 12, 3)->default(0);
        $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        if ($avecUuid) {
            $table->uuid('uuid')->nullable();
        }
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('authenticatable_type')->nullable();
        $table->unsignedBigInteger('authenticatable_id')->nullable();
        $table->timestamps();
    });

    Schema::create('roles', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('user_roles', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('user_id');
        $table->foreignId('role_id');
        $table->timestamps();
    });

    Schema::create('entrees_stock', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        $table->uuid('uuid')->nullable();
        $table->string('numero')->unique();
        $table->date('date_entree');
        $table->string('motif');
        $table->unsignedBigInteger('entrepot_id');
        if ($avecUuid) {
            $table->uuid('entrepot_uuid')->nullable();
            $table->uuid('valide_par_uuid')->nullable();
            $table->uuid('cree_par_uuid')->nullable();
        }
        $table->text('commentaire')->nullable();
        $table->string('statut')->default('en_attente');
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->unsignedBigInteger('cree_par')->nullable();
        $table->string('type_correction')->nullable();
        $table->decimal('stock_theorique', 12, 3)->nullable();
        $table->decimal('stock_physique', 12, 3)->nullable();
        $table->string('responsable_inventaire')->nullable();
        $table->date('date_inventaire')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });

    Schema::create('lignes_entree_stock', function (Blueprint $table): void {
        $table->id();
        $table->uuid('uuid')->nullable();
        $table->unsignedBigInteger('entree_stock_id');
        $table->uuid('entree_stock_uuid')->nullable();
        $table->unsignedBigInteger('article_id');
        $table->uuid('article_uuid')->nullable();
        $table->unsignedBigInteger('categorie_id')->nullable();
        $table->uuid('categorie_uuid')->nullable();
        $table->decimal('quantite', 12, 2);
        $table->string('unite')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('montant_total_ht', 14, 2)->nullable();
        $table->timestamps();
    });

    Schema::create('sorties_stock', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        $table->uuid('uuid')->nullable();
        $table->string('numero')->unique();
        $table->date('date_sortie');
        $table->string('motif');
        $table->unsignedBigInteger('entrepot_id');
        if ($avecUuid) {
            $table->uuid('entrepot_uuid')->nullable();
            $table->uuid('valide_par_uuid')->nullable();
            $table->uuid('cree_par_uuid')->nullable();
        }
        $table->text('commentaire')->nullable();
        $table->string('statut')->default('en_attente');
        $table->unsignedBigInteger('valide_par')->nullable();
        $table->timestamp('date_validation')->nullable();
        $table->unsignedBigInteger('cree_par')->nullable();
        $table->string('type_correction')->nullable();
        $table->decimal('stock_theorique', 12, 3)->nullable();
        $table->decimal('stock_physique', 12, 3)->nullable();
        $table->string('responsable_correction')->nullable();
        $table->date('date_constat')->nullable();
        $table->text('commentaire_correction')->nullable();
        $table->timestamps();
    });

    Schema::create('lignes_sorties_stock', function (Blueprint $table): void {
        $table->id();
        $table->uuid('uuid')->nullable();
        $table->unsignedBigInteger('sortie_stock_id');
        $table->uuid('sortie_stock_uuid')->nullable();
        $table->unsignedBigInteger('article_id');
        $table->uuid('article_uuid')->nullable();
        $table->decimal('quantite', 12, 2);
        $table->timestamps();
    });

    Schema::create('stocks_par_agence', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        if ($avecUuid) {
            $table->uuid('uuid')->nullable();
        }
        $table->unsignedBigInteger('article_id');
        if ($avecUuid) {
            $table->uuid('article_uuid')->nullable();
        }
        $table->unsignedBigInteger('entrepot_id');
        if ($avecUuid) {
            $table->uuid('entrepot_uuid')->nullable();
        }
        $table->decimal('stock_actuel', 12, 3)->default(0);
        $table->decimal('stock_min', 12, 3)->default(0);
        $table->decimal('stock_max', 12, 3)->default(0);
        $table->decimal('seuil_alerte', 12, 3)->default(0);
        $table->timestamps();
    });

    Schema::create('inventaires', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        if ($avecUuid) {
            $table->uuid('uuid')->nullable();
        }
        $table->string('numero');
        $table->date('date_inventaire');
        $table->unsignedBigInteger('entrepot_id')->nullable();
        if ($avecUuid) {
            $table->uuid('entrepot_uuid')->nullable();
        }
        $table->unsignedBigInteger('total_articles')->nullable();
        $table->unsignedBigInteger('articles_comptes')->nullable();
        $table->unsignedBigInteger('articles_avec_ecarts')->nullable();
        $table->decimal('total_ecarts', 12, 2)->default(0);
        $table->decimal('valeur_ecarts', 14, 2)->default(0);
        $table->unsignedBigInteger('entrees_creees')->default(0);
        $table->unsignedBigInteger('sorties_creees')->default(0);
        $table->string('statut')->nullable();
        $table->unsignedBigInteger('valide_par')->nullable();
        if ($avecUuid) {
            $table->uuid('valide_par_uuid')->nullable();
        }
        $table->timestamp('date_validation')->nullable();
        $table->text('commentaire')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        if ($avecUuid) {
            $table->uuid('created_by_uuid')->nullable();
        }
        $table->timestamps();
    });

    Schema::create('ligne_inventaires', function (Blueprint $table) use ($avecUuid): void {
        $table->id();
        if ($avecUuid) {
            $table->uuid('uuid')->nullable();
        }
        $table->unsignedBigInteger('inventaire_id');
        if ($avecUuid) {
            $table->uuid('inventaire_uuid')->nullable();
        }
        $table->unsignedBigInteger('article_id');
        if ($avecUuid) {
            $table->uuid('article_uuid')->nullable();
        }
        $table->unsignedBigInteger('entrepot_id')->nullable();
        if ($avecUuid) {
            $table->uuid('entrepot_uuid')->nullable();
        }
        $table->decimal('stock_theorique', 12, 2)->nullable();
        $table->decimal('stock_reel', 12, 2)->nullable();
        $table->decimal('ecart', 12, 2)->nullable();
        $table->decimal('prix_unitaire', 12, 2)->nullable();
        $table->decimal('valeur_ecart', 14, 2)->nullable();
        $table->string('unite')->nullable();
        $table->boolean('conforme')->default(false);
        $table->timestamps();
    });
}

function preparerDonneesInventaire(bool $avecUuid): array
{
    $agence = Agence::create(['libelle' => 'Agence Douala']);
    $categorie = CategorieArticle::create(['code' => 'CAT-INV', 'libelle' => 'Boissons']);
    $article = Article::create([
        'code' => 'ART-INV',
        'nom' => 'Article inventaire',
        'categorie_id' => $categorie->id,
        'prix_achat' => 100,
        'prix_vente_ht' => 150,
        'unite' => 'piece',
        'stock_actuel' => 20,
    ]);

    $stock = StockParEntrepot::create([
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 20,
    ]);

    $utilisateur = User::create([
        'name' => 'Superviseur Inventaire',
        'email' => 'inventaire-'.$avecUuid.'@example.test',
        'password' => bcrypt('secret'),
    ]);

    return [$agence, $article, $stock, $utilisateur];
}

dataset('schema_inventaire', [
    'avec colonnes UUID' => true,
    'schema legacy sans UUID' => false,
]);

it('charge les données et les statistiques dinventaire par entrepôt', function (bool $avecUuid): void {
    creerSchemaInventaire($avecUuid);
    [$agence, $article] = preparerDonneesInventaire($avecUuid);

    $utilisateur = User::first();

    $this->actingAs($utilisateur)
        ->getJson('/inventaire?entrepot_id='.$agence->id)
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $article->id)
        ->assertJsonPath('0.stock_theorique', '20.000');

    $this->actingAs($utilisateur)
        ->getJson('/inventaire/statistiques?entrepot_id='.$agence->id)
        ->assertOk()
        ->assertJsonPath('total_articles', 1)
        ->assertJsonPath('articles_avec_stock', 1);
})->with('schema_inventaire');

it('valide un inventaire et génère les corrections de stock avec leurs UUID', function (bool $avecUuid): void {
    creerSchemaInventaire($avecUuid);
    [$agence, $article, $stock, $utilisateur] = preparerDonneesInventaire($avecUuid);

    $reponse = $this->actingAs($utilisateur)->postJson('/inventaire/valider', [
        'entrepot_id' => $agence->id,
        'commentaire' => 'Comptage du jour',
        'entrees' => [
            ['article_id' => $article->id, 'entrepot_id' => $agence->id, 'quantite' => 5, 'prix_achat' => 100],
        ],
        'sorties' => [
            ['article_id' => $article->id, 'entrepot_id' => $agence->id, 'quantite' => 2],
        ],
        'articles' => [
            [
                'id' => $article->id,
                'entrepot_id' => $agence->id,
                'stock_theorique' => 20,
                'stock_reel' => 23,
                'ecart' => 3,
                'prix_unitaire' => 100,
                'valeur_ecart' => 300,
            ],
        ],
    ]);

    $reponse->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.entrees_creees', 1)
        ->assertJsonPath('data.sorties_creees', 1)
        ->assertJsonPath('data.total_articles', 1);

    expect(EntreeStock::count())->toBe(1)
        ->and(SortieStock::count())->toBe(1)
        ->and(Inventaire::count())->toBe(1)
        ->and(LigneInventaire::count())->toBe(1)
        ->and(LigneEntreeStock::count())->toBe(1)
        ->and(LigneSortieStock::count())->toBe(1)
        ->and((float) $stock->fresh()->stock_actuel)->toBe(23.0)
        ->and((float) $article->fresh()->stock_actuel)->toBe(23.0);

    $inventaire = Inventaire::first();
    $ligne = LigneInventaire::first();

    expect($inventaire->numero)->toStartWith('INV-');

    if ($avecUuid) {
        expect($inventaire->entrepot_uuid)->toBe($agence->uuid)
            ->and($ligne->article_uuid)->toBe($article->uuid)
            ->and($ligne->inventaire_uuid)->toBe($inventaire->uuid)
            ->and(EntreeStock::first()->entrepot_uuid)->toBe($agence->uuid)
            ->and(SortieStock::first()->entrepot_uuid)->toBe($agence->uuid)
            ->and(LigneEntreeStock::first()->article_uuid)->toBe($article->uuid)
            ->and(LigneEntreeStock::first()->entree_stock_uuid)->toBe(EntreeStock::first()->uuid)
            ->and(LigneSortieStock::first()->article_uuid)->toBe($article->uuid)
            ->and(LigneSortieStock::first()->sortie_stock_uuid)->toBe(SortieStock::first()->uuid)
            ->and($inventaire->valide_par_uuid)->toBe($utilisateur->uuid);
    } else {
        expect((int) $inventaire->entrepot_id)->toBe($agence->id)
            ->and((int) $ligne->article_id)->toBe($article->id)
            ->and((int) $ligne->inventaire_id)->toBe($inventaire->id)
            ->and((int) EntreeStock::first()->entrepot_id)->toBe($agence->id)
            ->and((int) SortieStock::first()->entrepot_id)->toBe($agence->id)
            ->and((int) LigneEntreeStock::first()->article_id)->toBe($article->id)
            ->and((int) LigneSortieStock::first()->article_id)->toBe($article->id);
    }
})->with('schema_inventaire');

it('liste et affiche les inventaires avec leurs relations', function (bool $avecUuid): void {
    creerSchemaInventaire($avecUuid);
    [$agence, $article, $stock, $utilisateur] = preparerDonneesInventaire($avecUuid);

    $this->actingAs($utilisateur)->postJson('/inventaire/valider', [
        'entrepot_id' => $agence->id,
        'articles' => [
            [
                'id' => $article->id,
                'entrepot_id' => $agence->id,
                'stock_theorique' => 20,
                'stock_reel' => 20,
                'ecart' => 0,
            ],
        ],
    ])->assertOk();

    $inventaire = Inventaire::first();

    $this->actingAs($utilisateur)
        ->getJson('/inventaire/liste')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.numero', $inventaire->numero);

    $this->actingAs($utilisateur)
        ->getJson('/inventaire/'.$inventaire->id)
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $inventaire->id)
        ->assertJsonCount(1, 'data.lignes');
})->with('schema_inventaire');
