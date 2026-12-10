<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\EntreeStock;
use App\Models\Inventaire;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerContexteImportInventaire(): array
{
    $user = User::factory()->create();
    $agence = Agence::query()->create([
        'libelle' => 'Agence Import',
        'identifiant' => 'AG-IMP',
        'ville' => 'Douala',
        'localisation' => 'Akwa',
        'depot' => 'Depot Import',
        'tel_1' => '690000001',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);
    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-IMP',
        'libelle' => 'Import',
    ]);

    $articles = [];

    foreach ([
        'A' => ['stock' => 0, 'prix' => 1000],
        'B' => ['stock' => 0, 'prix' => 2000],
        'C' => ['stock' => 0, 'prix' => 500],
        'D' => ['stock' => 0, 'prix' => 300],
    ] as $suffixe => $config) {
        $articles[$suffixe] = Article::query()->create([
            'code' => 'ART-IMP-'.$suffixe,
            'nom' => 'Article import '.$suffixe,
            'categorie_id' => $categorie->id,
            'prix_achat' => $config['prix'],
            'prix_vente_ht' => $config['prix'] + 100,
            'unite' => 'piece',
            'stock_actuel' => $config['stock'],
            'actif' => true,
        ]);

        StockParEntrepot::query()->create([
            'article_id' => $articles[$suffixe]->id,
            'entrepot_id' => $agence->id,
            'stock_actuel' => $config['stock'],
        ]);
    }

    return [$user, $agence, $articles];
}

function mappingImportInventaire(): array
{
    return [
        'agence' => 'Agence',
        'code' => 'Code',
        'designation' => 'Désignation',
        'date_inventaire' => 'Date',
        'stock_theorique' => 'Stock théorique',
        'stock_reel' => 'Stock réel',
    ];
}

it('importe des lignes en brouillon sans générer de mouvement de stock', function () {
    [$user, $agence, $articles] = creerContexteImportInventaire();

    $response = $this->actingAs($user)->postJson('/inventaire/importer', [
        'entrepot_id' => $agence->id,
        'date_inventaire' => '2026-12-01',
        'commentaire' => 'Import mensuel',
        'fichier' => 'inventaire-decembre.xlsx',
        'mapping' => mappingImportInventaire(),
        'rows' => [
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-A',
                'Désignation' => 'Article import A',
                'Date' => '01/12/2026',
                'Stock théorique' => '10',
                'Stock réel' => '13',
            ],
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-B',
                'Désignation' => 'Article import B',
                'Date' => '01/12/2026',
                'Stock théorique' => '8',
                'Stock réel' => '5',
            ],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.lignes_importees', 2)
        ->assertJsonPath('data.lignes_ignorees', 0)
        ->assertJsonCount(1, 'data.inventaires');

    $inventaire = Inventaire::query()->firstOrFail();

    expect($inventaire->statut)->toBe('brouillon')
        ->and($inventaire->origine)->toBe('import')
        ->and($inventaire->fichier_importe)->toBe('inventaire-decembre.xlsx')
        ->and($inventaire->total_articles)->toBe(2)
        ->and($inventaire->articles_avec_ecarts)->toBe(2)
        ->and(EntreeStock::query()->count())->toBe(0)
        ->and(SortieStock::query()->count())->toBe(0);

    $ligneA = $inventaire->lignes()->where('article_id', $articles['A']->id)->firstOrFail();
    $ligneB = $inventaire->lignes()->where('article_id', $articles['B']->id)->firstOrFail();

    expect((float) $ligneA->stock_theorique)->toBe(10.0)
        ->and((float) $ligneA->stock_reel)->toBe(13.0)
        ->and((float) $ligneA->ecart)->toBe(3.0)
        ->and((float) $ligneB->stock_theorique)->toBe(8.0)
        ->and((float) $ligneB->stock_reel)->toBe(5.0)
        ->and((float) $ligneB->ecart)->toBe(-3.0);
});

it('valide un import en créant une entrée théorique puis les corrections et borne les stocks négatifs à zéro', function () {
    [$user, $agence, $articles] = creerContexteImportInventaire();

    $inventaireId = $this->actingAs($user)->postJson('/inventaire/importer', [
        'entrepot_id' => $agence->id,
        'date_inventaire' => '2026-12-02',
        'commentaire' => 'Import avec écarts',
        'mapping' => mappingImportInventaire(),
        'rows' => [
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-A',
                'Désignation' => 'Article import A',
                'Date' => '02/12/2026',
                'Stock théorique' => '10',
                'Stock réel' => '13',
            ],
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-B',
                'Désignation' => 'Article import B',
                'Date' => '02/12/2026',
                'Stock théorique' => '10',
                'Stock réel' => '7',
            ],
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-C',
                'Désignation' => 'Article import C',
                'Date' => '02/12/2026',
                'Stock théorique' => '-5',
                'Stock réel' => '4',
            ],
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-D',
                'Désignation' => 'Article import D',
                'Date' => '02/12/2026',
                'Stock théorique' => '5',
                'Stock réel' => '-2',
            ],
        ],
    ])->assertCreated()->json('data.inventaires.0.id');

    $inventaire = Inventaire::query()->findOrFail($inventaireId);

    $ligneC = $inventaire->lignes()->where('article_id', $articles['C']->id)->firstOrFail();
    $ligneD = $inventaire->lignes()->where('article_id', $articles['D']->id)->firstOrFail();

    expect((float) $ligneC->stock_theorique)->toBe(0.0)
        ->and((float) $ligneC->stock_reel)->toBe(4.0)
        ->and((float) $ligneC->ecart)->toBe(4.0)
        ->and((float) $ligneD->stock_theorique)->toBe(5.0)
        ->and((float) $ligneD->stock_reel)->toBe(0.0)
        ->and((float) $ligneD->ecart)->toBe(-5.0);

    $response = $this->actingAs($user)->postJson("/inventaire/{$inventaireId}/valider");

    $response->assertOk()
        ->assertJsonPath('data.entrees_creees', 5)
        ->assertJsonPath('data.sorties_creees', 2);

    expect((float) $articles['A']->fresh()->stock_actuel)->toBe(13.0)
        ->and((float) $articles['B']->fresh()->stock_actuel)->toBe(7.0)
        ->and((float) $articles['C']->fresh()->stock_actuel)->toBe(4.0)
        ->and((float) $articles['D']->fresh()->stock_actuel)->toBe(0.0)
        ->and(EntreeStock::query()->count())->toBe(5)
        ->and(SortieStock::query()->count())->toBe(2);

    $entreeTheoriqueA = EntreeStock::query()
        ->where('type_correction', 'inventaire_import')
        ->where('motif', "Import d'inventaire - Stock théorique")
        ->whereHas('lignes', fn ($lignes) => $lignes->where('article_id', $articles['A']->id))
        ->firstOrFail();

    expect((float) $entreeTheoriqueA->lignes()->sum('quantite'))->toBe(10.0)
        ->and((float) $entreeTheoriqueA->stock_physique)->toBe(10.0);

    $ligneA = $inventaire->lignes()->where('article_id', $articles['A']->id)->firstOrFail();
    $ligneB = $inventaire->lignes()->where('article_id', $articles['B']->id)->firstOrFail();

    expect($ligneA->entree_theorique_id)->not->toBeNull()
        ->and($ligneA->entree_stock_id)->not->toBeNull()
        ->and($ligneB->entree_theorique_id)->not->toBeNull()
        ->and($ligneB->sortie_stock_id)->not->toBeNull();
});

it('ignore les lignes dont article est introuvable et rapporte les erreurs', function () {
    [$user, $agence] = creerContexteImportInventaire();

    $response = $this->actingAs($user)->postJson('/inventaire/importer', [
        'entrepot_id' => $agence->id,
        'date_inventaire' => '2026-12-03',
        'mapping' => mappingImportInventaire(),
        'rows' => [
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-A',
                'Désignation' => 'Article import A',
                'Date' => '03/12/2026',
                'Stock théorique' => '1',
                'Stock réel' => '1',
            ],
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-INCONNU',
                'Désignation' => 'Article inconnu',
                'Date' => '03/12/2026',
                'Stock théorique' => '1',
                'Stock réel' => '1',
            ],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.lignes_importees', 1)
        ->assertJsonPath('data.lignes_ignorees', 1)
        ->assertJsonPath('data.erreurs.0.row', 3);

    expect($response->json('data.erreurs.0.message'))->toContain('introuvable');

    $inventaire = Inventaire::query()->firstOrFail();

    expect($inventaire->lignes)->toHaveCount(1);
});

it('regroupe les lignes par agence et par date en inventaires distincts', function () {
    [$user, $agence, $articles] = creerContexteImportInventaire();

    $agenceSecondaire = Agence::query()->create([
        'libelle' => 'Agence Import 2',
        'identifiant' => 'AG-IMP-2',
        'ville' => 'Yaoundé',
        'localisation' => 'Centre',
        'depot' => 'Depot Import 2',
        'tel_1' => '690000002',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);

    $response = $this->actingAs($user)->postJson('/inventaire/importer', [
        'entrepot_id' => $agence->id,
        'date_inventaire' => '2026-12-05',
        'mapping' => mappingImportInventaire(),
        'rows' => [
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-A',
                'Désignation' => 'Article import A',
                'Date' => '05/12/2026',
                'Stock théorique' => '1',
                'Stock réel' => '1',
            ],
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-IMP-B',
                'Désignation' => 'Article import B',
                'Date' => '06/12/2026',
                'Stock théorique' => '2',
                'Stock réel' => '2',
            ],
            [
                'Agence' => 'AG-IMP-2',
                'Code' => 'ART-IMP-A',
                'Désignation' => 'Article import A',
                'Date' => '05/12/2026',
                'Stock théorique' => '3',
                'Stock réel' => '3',
            ],
        ],
    ]);

    $response->assertCreated()->assertJsonCount(3, 'data.inventaires');

    expect(Inventaire::query()->count())->toBe(3)
        ->and(Inventaire::query()->where('entrepot_id', $agenceSecondaire->id)->count())->toBe(1)
        ->and(Inventaire::query()->whereDate('date_inventaire', '2026-12-06')->count())->toBe(1);
});

it('refuse un import dont aucune ligne ne peut être exploitée', function () {
    [$user, $agence] = creerContexteImportInventaire();

    $this->actingAs($user)->postJson('/inventaire/importer', [
        'entrepot_id' => $agence->id,
        'date_inventaire' => '2026-12-04',
        'mapping' => mappingImportInventaire(),
        'rows' => [
            [
                'Agence' => 'AG-IMP',
                'Code' => 'ART-INCONNU',
                'Désignation' => 'Article inconnu',
                'Date' => '04/12/2026',
                'Stock théorique' => '1',
                'Stock réel' => '1',
            ],
        ],
    ])->assertStatus(422);

    expect(Inventaire::query()->count())->toBe(0);
});
