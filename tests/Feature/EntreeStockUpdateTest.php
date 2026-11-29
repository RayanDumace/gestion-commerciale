<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\Conditionnement;
use App\Models\EntreeStock;
use App\Models\LigneEntreeStock;
use App\Services\ConditionnementResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::create('agences', function (Blueprint $table): void {
        $table->id();
        $table->string('identifiant');
        $table->string('libelle');
        $table->string('ville');
        $table->string('localisation');
        $table->string('depot');
        $table->string('tel_1');
        $table->string('responsable');
        $table->string('type_agence')->default('agence');
        $table->string('statut')->default('active');
        $table->boolean('systeme_securite')->default(false);
        $table->boolean('camera_surveillance')->default(false);
        $table->boolean('garde_securite')->default(false);
        $table->boolean('zone_livraison')->default(true);
        $table->timestamps();
    });

    Schema::create('conditionnements', function (Blueprint $table): void {
        $table->id();
        $table->string('conditionnement');
        $table->string('libelle');
        $table->decimal('multiplicateur', 12, 4)->default(1);
        $table->text('description')->nullable();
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
        $table->foreignId('categorie_id')->nullable();
        $table->string('unite')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('prix_vente_ht', 12, 2)->nullable();
        $table->boolean('actif')->default(true);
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
        $table->foreignId('cree_par')->nullable();
        $table->foreignId('modifie_par')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('lignes_entree_stock', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('entree_stock_id');
        $table->foreignId('article_id');
        $table->foreignId('categorie_id')->nullable();
        $table->foreignId('entrepot_id')->nullable();
        $table->foreignId('production_id')->nullable();
        $table->decimal('quantite', 12, 2);
        $table->string('unite');
        $table->string('type_saisie')->nullable();
        $table->decimal('multiplicateur', 12, 4)->nullable();
        $table->string('conditionnement')->nullable();
        $table->decimal('prix_achat', 12, 2)->nullable();
        $table->decimal('montant_total_ht', 14, 2)->nullable();
        $table->date('date_peremption')->nullable();
        $table->timestamps();
    });
});

afterEach(function (): void {
    ConditionnementResolver::forgetCache();
    Schema::dropIfExists('lignes_entree_stock');
    Schema::dropIfExists('entrees_stock');
    Schema::dropIfExists('articles');
    Schema::dropIfExists('categorie_articles');
    Schema::dropIfExists('conditionnements');
    Schema::dropIfExists('agences');
});

test('an entry update moves every line to the selected destination and keeps duplicate articles', function (): void {
    $ancienneDestination = creerAgenceEntreeStock('DEP-OLD', 'Ancien dépôt');
    $nouvelleDestination = creerAgenceEntreeStock('DEP-NEW', 'Nouveau dépôt');

    Conditionnement::query()->create([
        'conditionnement' => 'CARTON-6',
        'libelle' => 'CARTON',
        'multiplicateur' => 6,
        'actif' => true,
    ]);

    $categorie = CategorieArticle::query()->create([
        'code' => 'BOISSONS',
        'libelle' => 'Boissons',
        'conditionnement' => 'CARTON-6',
        'actif' => true,
    ]);

    $article = Article::query()->create([
        'code' => 'ART-DOUBLE',
        'nom' => 'Article conditionné',
        'categorie_id' => $categorie->id,
        'unite' => 'Pièce',
        'prix_achat' => 100,
        'prix_vente_ht' => 150,
        'actif' => true,
    ]);

    $entree = EntreeStock::query()->create([
        'numero' => 'BE-DEST-001',
        'date_entree' => '2026-09-03',
        'motif' => 'Achat Fournisseur',
        'entrepot_id' => $ancienneDestination->id,
        'statut' => 'en_attente',
    ]);

    LigneEntreeStock::query()->create([
        'entree_stock_id' => $entree->id,
        'article_id' => $article->id,
        'categorie_id' => $categorie->id,
        'entrepot_id' => $ancienneDestination->id,
        'quantite' => 1,
        'unite' => 'Pièce',
        'type_saisie' => 'piece',
        'multiplicateur' => 1,
        'prix_achat' => 100,
    ]);

    $response = $this->putJson("http://localhost/entrees-stock/{$entree->id}", [
        'numero' => $entree->numero,
        'date_entree' => '2026-09-03',
        'motif' => 'Achat Fournisseur',
        'type_destination' => 'entrepot',
        'entrepot_id' => $nouvelleDestination->id,
        'lignes' => [
            [
                'article_id' => $article->id,
                'quantite' => 60,
                'unite' => 'CARTON',
                'type_saisie' => 'pack',
                'multiplicateur' => 6,
                'conditionnement' => 'CARTON-6',
                'prix_achat' => 100,
                'entrepot_id' => $nouvelleDestination->id,
            ],
            [
                'article_id' => $article->id,
                'quantite' => 3,
                'unite' => 'Pièce',
                'type_saisie' => 'piece',
                'multiplicateur' => 1,
                'prix_achat' => 100,
            ],
        ],
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('entrepot_id', $nouvelleDestination->id)
        ->assertJsonCount(2, 'lignes')
        ->assertJsonPath('lignes.0.entrepot.libelle', 'Nouveau dépôt')
        ->assertJsonPath('lignes.1.entrepot.libelle', 'Nouveau dépôt');

    $entree->refresh();
    $lignes = $entree->lignes()->orderBy('id')->get();

    expect($entree->entrepot_id)->toBe($nouvelleDestination->id)
        ->and($lignes)->toHaveCount(2)
        ->and($lignes->pluck('article_id')->unique()->all())->toBe([$article->id])
        ->and($lignes->pluck('entrepot_id')->unique()->all())->toBe([$nouvelleDestination->id])
        ->and($lignes->pluck('type_saisie')->all())->toBe(['pack', 'piece'])
        ->and($lignes->pluck('quantite')->map(fn (string $quantite): float => (float) $quantite)->all())->toBe([60.0, 3.0]);
});

function creerAgenceEntreeStock(string $identifiant, string $libelle): Agence
{
    return Agence::withoutEvents(fn (): Agence => Agence::query()->create([
        'identifiant' => $identifiant,
        'libelle' => $libelle,
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => $libelle,
        'tel_1' => '600000000',
        'responsable' => 'Responsable test',
        'type_agence' => 'entrepot',
        'statut' => 'active',
    ]));
}
