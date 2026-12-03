<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\EntreeStock;
use App\Models\Inventaire;
use App\Models\LigneInventaire;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerDependancesInventaire(): array
{
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'libelle' => 'Agence Inventaire',
        'identifiant' => 'AG-INV',
        'ville' => 'Douala',
        'localisation' => 'Akwa',
        'depot' => 'Depot Inventaire',
        'tel_1' => '690000000',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);
    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-INV',
        'libelle' => 'Boissons',
    ]);
    $articleA = Article::query()->create([
        'code' => 'ART-INV-A',
        'nom' => 'Article A',
        'categorie_id' => $categorie->id,
        'prix_achat' => 1000,
        'prix_vente_ht' => 1500,
        'unite' => 'piece',
        'stock_actuel' => 10,
        'actif' => true,
    ]);
    $articleB = Article::query()->create([
        'code' => 'ART-INV-B',
        'nom' => 'Article B',
        'categorie_id' => $categorie->id,
        'prix_achat' => 2000,
        'prix_vente_ht' => 2500,
        'unite' => 'piece',
        'stock_actuel' => 8,
        'actif' => true,
    ]);

    StockParEntrepot::query()->create([
        'article_id' => $articleA->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 10,
    ]);
    StockParEntrepot::query()->create([
        'article_id' => $articleB->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 8,
    ]);

    return [$user, $agence, $articleA, $articleB];
}

it('crée un inventaire en brouillon sans toucher au stock et permet de le modifier', function () {
    [$user, $agence, $articleA, $articleB] = creerDependancesInventaire();

    $response = $this->actingAs($user)->postJson('/inventaire', [
        'entrepot_id' => $agence->id,
        'date_inventaire' => now()->toDateString(),
        'commentaire' => 'Comptage du jour',
        'articles' => [
            ['article_id' => $articleA->id, 'stock_reel' => 13],
            ['article_id' => $articleB->id],
        ],
    ]);

    $response->assertCreated()->assertJsonPath('data.statut', 'brouillon');
    $inventaire = Inventaire::query()->firstOrFail();

    expect($inventaire->numero)->toStartWith('INV-')
        ->and($inventaire->statut)->toBe('brouillon')
        ->and($inventaire->lignes)->toHaveCount(2)
        ->and((float) $articleA->fresh()->stock_actuel)->toBe(10.0)
        ->and(EntreeStock::query()->count())->toBe(0)
        ->and(SortieStock::query()->count())->toBe(0);

    $ligneA = $inventaire->lignes->firstWhere('article_id', $articleA->id);
    expect((float) $ligneA->stock_theorique)->toBe(10.0)
        ->and((float) $ligneA->stock_reel)->toBe(13.0)
        ->and((float) $ligneA->ecart)->toBe(3.0);

    $this->actingAs($user)->putJson("/inventaire/{$inventaire->id}", [
        'entrepot_id' => $agence->id,
        'commentaire' => 'Comptage corrigé',
        'articles' => [
            ['article_id' => $articleA->id, 'stock_reel' => 9],
        ],
    ])->assertOk();

    $inventaire->refresh()->load('lignes');
    expect($inventaire->lignes)->toHaveCount(1)
        ->and((float) $inventaire->lignes->first()->ecart)->toBe(-1.0)
        ->and($inventaire->commentaire)->toBe('Comptage corrigé');
});

it('valide un brouillon et génère une entrée ou une sortie selon le sens des écarts', function () {
    [$user, $agence, $articleA, $articleB] = creerDependancesInventaire();

    $articleC = Article::query()->create([
        'code' => 'ART-INV-C',
        'nom' => 'Article C non compté',
        'categorie_id' => $articleA->categorie_id,
        'prix_achat' => 500,
        'unite' => 'piece',
        'stock_actuel' => 4,
        'actif' => true,
    ]);
    StockParEntrepot::query()->create([
        'article_id' => $articleC->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 4,
    ]);

    $inventaireId = $this->actingAs($user)->postJson('/inventaire', [
        'entrepot_id' => $agence->id,
        'articles' => [
            ['article_id' => $articleA->id, 'stock_reel' => 13],
            ['article_id' => $articleB->id, 'stock_reel' => 5],
            ['article_id' => $articleC->id],
        ],
    ])->assertCreated()->json('data.id');

    $response = $this->actingAs($user)->postJson("/inventaire/{$inventaireId}/valider");

    $response->assertOk()
        ->assertJsonPath('data.entrees_creees', 1)
        ->assertJsonPath('data.sorties_creees', 1);

    $inventaire = Inventaire::query()->findOrFail($inventaireId);

    expect($inventaire->statut)->toBe('valide')
        ->and($inventaire->articles_comptes)->toBe(2)
        ->and($inventaire->articles_avec_ecarts)->toBe(2)
        ->and(EntreeStock::query()->count())->toBe(1)
        ->and(SortieStock::query()->count())->toBe(1)
        ->and((float) $articleA->fresh()->stock_actuel)->toBe(13.0)
        ->and((float) $articleB->fresh()->stock_actuel)->toBe(5.0)
        ->and((float) $articleC->fresh()->stock_actuel)->toBe(4.0);

    $entree = EntreeStock::query()->firstOrFail();
    $sortie = SortieStock::query()->firstOrFail();

    expect($entree->motif)->toContain("Correction d'Inventaire")
        ->and((float) $entree->lignes()->sum('quantite'))->toBe(3.0)
        ->and($sortie->motif)->toContain("Correction d'Inventaire")
        ->and((float) $sortie->lignes()->sum('quantite'))->toBe(3.0);

    $ligneA = $inventaire->lignes()->where('article_id', $articleA->id)->firstOrFail();
    $ligneB = $inventaire->lignes()->where('article_id', $articleB->id)->firstOrFail();
    $ligneC = $inventaire->lignes()->where('article_id', $articleC->id)->firstOrFail();

    expect($ligneA->entree_stock_id)->not->toBeNull()
        ->and($ligneB->sortie_stock_id)->not->toBeNull()
        ->and($ligneC->entree_stock_id)->toBeNull()
        ->and($ligneC->sortie_stock_id)->toBeNull();
});

it('justifie les écarts par ligne après validation', function () {
    [$user, $agence, $articleA] = creerDependancesInventaire();

    $inventaireId = $this->actingAs($user)->postJson('/inventaire', [
        'entrepot_id' => $agence->id,
        'articles' => [
            ['article_id' => $articleA->id, 'stock_reel' => 7],
        ],
    ])->assertCreated()->json('data.id');

    $this->actingAs($user)->postJson("/inventaire/{$inventaireId}/valider")->assertOk();

    $ligne = LigneInventaire::query()->where('inventaire_id', $inventaireId)->firstOrFail();

    $this->actingAs($user)->postJson("/inventaire/{$inventaireId}/justifier", [
        'justifications' => [
            ['id' => $ligne->id, 'justification' => 'Casse constatée pendant le transport'],
        ],
    ])->assertOk()
        ->assertJsonPath('data.lignes.0.justifie', true);

    $ligne->refresh();
    expect($ligne->justifie)->toBeTrue()
        ->and($ligne->justification)->toBe('Casse constatée pendant le transport')
        ->and((int) $ligne->justifie_par)->toBe($user->id)
        ->and($ligne->date_justification)->not->toBeNull();

    $this->actingAs($user)->getJson("/inventaire/{$inventaireId}")
        ->assertOk()
        ->assertJsonPath('data.lignes_ecart_non_justifiees', 0)
        ->assertJsonPath('data.lignes_ecart_justifiees', 1);
});

it('refuse de supprimer un inventaire validé mais supprime un brouillon', function () {
    [$user, $agence, $articleA] = creerDependancesInventaire();

    $brouillonId = $this->actingAs($user)->postJson('/inventaire', [
        'entrepot_id' => $agence->id,
        'articles' => [['article_id' => $articleA->id, 'stock_reel' => 10]],
    ])->assertCreated()->json('data.id');

    $this->actingAs($user)->deleteJson("/inventaire/{$brouillonId}")->assertOk();
    expect(Inventaire::query()->count())->toBe(0);

    $valideId = $this->actingAs($user)->postJson('/inventaire', [
        'entrepot_id' => $agence->id,
        'articles' => [['article_id' => $articleA->id, 'stock_reel' => 10]],
    ])->assertCreated()->json('data.id');

    $this->actingAs($user)->postJson("/inventaire/{$valideId}/valider")->assertOk();
    $this->actingAs($user)->deleteJson("/inventaire/{$valideId}")->assertStatus(422);
    expect(Inventaire::query()->count())->toBe(1);
});

it('inclut les articles sans stock uniquement quand tous les articles sont demandés', function () {
    [$user, $agence, $articleA] = creerDependancesInventaire();

    $articleSansStock = Article::query()->create([
        'code' => 'ART-INV-Z',
        'nom' => 'Article Z sans stock',
        'categorie_id' => $articleA->categorie_id,
        'prix_achat' => 100,
        'unite' => 'piece',
        'stock_actuel' => 0,
        'actif' => true,
    ]);

    $this->actingAs($user)
        ->getJson("/inventaire?entrepot_id={$agence->id}")
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonMissing(['id' => $articleSansStock->id]);

    $this->actingAs($user)
        ->getJson("/inventaire?entrepot_id={$agence->id}&inclure_tous_articles=1")
        ->assertOk()
        ->assertJsonCount(3)
        ->assertJsonPath('0.nom', 'Article A')
        ->assertJsonPath('1.nom', 'Article B')
        ->assertJsonPath('2.nom', 'Article Z sans stock');
});

it('refuse de valider un brouillon sans aucun article compté', function () {
    [$user, $agence, $articleA] = creerDependancesInventaire();

    $inventaireId = $this->actingAs($user)->postJson('/inventaire', [
        'entrepot_id' => $agence->id,
        'articles' => [['article_id' => $articleA->id]],
    ])->assertCreated()->json('data.id');

    $this->actingAs($user)
        ->postJson("/inventaire/{$inventaireId}/valider")
        ->assertStatus(422);

    expect(Inventaire::query()->findOrFail($inventaireId)->statut)->toBe('brouillon')
        ->and(EntreeStock::query()->count())->toBe(0)
        ->and(SortieStock::query()->count())->toBe(0);
});
