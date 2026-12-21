<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\Depreciation;
use App\Models\EcritureComptable;
use App\Models\StockParEntrepot;
use App\Models\TypeDepreciation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerContexteDepreciation(): array
{
    $user = User::factory()->create();

    $agence = Agence::query()->create([
        'libelle' => 'Agence Dépréciation',
        'identifiant' => 'AG-DEP',
        'ville' => 'Douala',
        'localisation' => 'Akwa',
        'depot' => 'Depot Dépréciation',
        'tel_1' => '690000002',
        'responsable' => 'Test',
        'statut' => 'active',
    ]);

    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-DEP',
        'libelle' => 'Dépréciation',
    ]);

    $article = Article::query()->create([
        'code' => 'ART-DEP-A',
        'nom' => 'Article à déprécier',
        'categorie_id' => $categorie->id,
        'prix_achat' => 1000,
        'prix_vente_ht' => 1500,
        'unite' => 'piece',
        'stock_actuel' => 10,
        'actif' => true,
    ]);

    StockParEntrepot::query()->create([
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 10,
    ]);

    return [$user, $agence, $article];
}

it('crée un brouillon de dépréciation au CMUP sans modifier le stock', function () {
    [$user, $agence, $article] = creerContexteDepreciation();
    $type = TypeDepreciation::query()->where('code', 'CASSE')->firstOrFail();

    $response = $this->actingAs($user)->postJson('/depreciations', [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'type_depreciation_id' => $type->id,
        'observation' => 'Casse constatée en magasin',
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 4, 'taux' => 50],
        ],
    ]);

    $response->assertCreated();

    $depreciation = Depreciation::query()->firstOrFail();

    expect($depreciation->numero)->toStartWith('DEP-')
        ->and($depreciation->statut)->toBe('brouillon')
        ->and($depreciation->nature)->toBe('depreciation')
        ->and((float) $depreciation->total_valeur_brute)->toBe(4000.0)
        ->and((float) $depreciation->total_depreciation)->toBe(2000.0)
        ->and((float) $depreciation->total_valeur_nette)->toBe(2000.0)
        ->and($depreciation->lignes)->toHaveCount(1)
        ->and((float) $depreciation->lignes->first()->cmup_unitaire)->toBe(1000.0)
        ->and((float) $article->fresh()->stock_actuel)->toBe(10.0)
        ->and((float) StockParEntrepot::query()->firstOrFail()->stock_actuel)->toBe(10.0)
        ->and(EcritureComptable::query()->count())->toBe(0);
});

it('valide une dépréciation, génère les écritures et verrouille le document', function () {
    [$user, $agence, $article] = creerContexteDepreciation();

    $depreciation = Depreciation::query()->create([
        'numero' => 'DEP-TEST-0001',
        'date_constat' => now()->toDateString(),
        'nature' => 'depreciation',
        'statut' => 'brouillon',
        'entrepot_id' => $agence->id,
        'created_by' => $user->id,
        'total_valeur_brute' => 4000,
        'total_depreciation' => 2000,
        'total_valeur_nette' => 2000,
        'quantite_totale' => 4,
        'nombre_articles' => 1,
    ]);

    $depreciation->lignes()->create([
        'article_id' => $article->id,
        'quantite' => 4,
        'unite' => 'piece',
        'cmup_unitaire' => 1000,
        'valeur_brute' => 4000,
        'taux' => 50,
        'montant_depreciation' => 2000,
        'valeur_nette' => 2000,
    ]);

    $this->actingAs($user)->postJson("/depreciations/{$depreciation->id}/valider")->assertOk();

    $depreciation->refresh();

    expect($depreciation->statut)->toBe('validee')
        ->and($depreciation->valide_par)->toBe($user->id)
        ->and($depreciation->date_validation)->not->toBeNull();

    $ecriture = EcritureComptable::query()->with('lignes')->where('type_source', 'depreciation')->firstOrFail();

    expect($ecriture->lignes)->toHaveCount(2)
        ->and((float) $ecriture->lignes->sum('debit'))->toBe(2000.0)
        ->and((float) $ecriture->lignes->sum('credit'))->toBe(2000.0)
        ->and($ecriture->lignes->pluck('compte')->all())->toBe(['6813', '391']);

    $this->actingAs($user)->putJson("/depreciations/{$depreciation->id}", [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 2],
        ],
    ])->assertUnprocessable();
});

it('reprend une dépréciation validée et comptabilise la reprise', function () {
    [$user, $agence, $article] = creerContexteDepreciation();

    $this->actingAs($user)->postJson('/depreciations', [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 4, 'taux' => 50],
        ],
    ])->assertCreated();

    $origine = Depreciation::query()->firstOrFail();

    $this->actingAs($user)->postJson("/depreciations/{$origine->id}/valider")->assertOk();

    $ligneOrigine = $origine->lignes()->firstOrFail();

    $this->actingAs($user)->postJson("/depreciations/{$origine->id}/reprendre", [
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['ligne_id' => $ligneOrigine->id, 'montant' => 800],
        ],
    ])->assertCreated();

    $reprise = Depreciation::query()->where('nature', 'reprise')->firstOrFail();

    expect($reprise->numero)->toStartWith('REP-')
        ->and($reprise->depreciation_origine_id)->toBe($origine->id)
        ->and((float) $reprise->total_depreciation)->toBe(800.0)
        ->and($reprise->lignes)->toHaveCount(1);

    $this->actingAs($user)->postJson("/depreciations/{$reprise->id}/valider")->assertOk();

    $ecritureReprise = EcritureComptable::query()->with('lignes')
        ->where('type_source', 'depreciation')
        ->where('source_id', $reprise->id)
        ->firstOrFail();

    expect($ecritureReprise->lignes->pluck('compte')->all())->toBe(['391', '7813'])
        ->and((float) $ecritureReprise->lignes->sum('debit'))->toBe(800.0)
        ->and((float) $ecritureReprise->lignes->sum('credit'))->toBe(800.0);

    $valorisation = $this->actingAs($user)->getJson('/valorisation-stock/donnees?entrepot_id='.$agence->id)->assertOk();
    $ligne = collect($valorisation->json('lignes'))->firstWhere('article_id', $article->id);

    expect((float) $ligne['depreciation_cumulee'])->toBe(1200.0)
        ->and((float) $ligne['valeur_cmp'])->toBe(10000.0)
        ->and((float) $ligne['valeur_nette'])->toBe(8800.0);

    $csv = $this->actingAs($user)->get('/valorisation-stock/export/csv?entrepot_id='.$agence->id)->assertOk();

    expect($csv->streamedContent())->toContain('Dépréciation cumulée')
        ->and($csv->streamedContent())->toContain('8 800');
});

it('annule une dépréciation validée et supprime ses écritures', function () {
    [$user, $agence, $article] = creerContexteDepreciation();

    $this->actingAs($user)->postJson('/depreciations', [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 4, 'taux' => 50],
        ],
    ])->assertCreated();

    $depreciation = Depreciation::query()->firstOrFail();
    $this->actingAs($user)->postJson("/depreciations/{$depreciation->id}/valider")->assertOk();

    expect(EcritureComptable::query()->where('type_source', 'depreciation')->count())->toBe(1);

    $this->actingAs($user)->postJson("/depreciations/{$depreciation->id}/annuler", [
        'motif' => 'Erreur de saisie',
    ])->assertOk();

    $depreciation->refresh();

    expect($depreciation->statut)->toBe('annulee')
        ->and($depreciation->motif_annulation)->toBe('Erreur de saisie')
        ->and(EcritureComptable::query()->where('type_source', 'depreciation')->count())->toBe(0);
});

it('refuse une quantité supérieure au stock disponible', function () {
    [$user, $agence, $article] = creerContexteDepreciation();

    $this->actingAs($user)->postJson('/depreciations', [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 12, 'taux' => 50],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['lignes.0.quantite']);

    expect(Depreciation::query()->count())->toBe(0);
});

it('refuse un constat dont le montant de dépréciation est nul', function () {
    [$user, $agence, $article] = creerContexteDepreciation();

    $this->actingAs($user)->postJson('/depreciations', [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 2, 'taux' => 0, 'montant' => 0],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['lignes.0.montant']);

    expect(Depreciation::query()->count())->toBe(0);
});

it('refuse la création sans la permission dédiée', function () {
    [$user, $agence, $article] = creerContexteDepreciation();
    $user->update(['authenticatable_type' => 'App\\Models\\Employe']);

    $this->actingAs($user)->postJson('/depreciations', [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 1, 'taux' => 10],
        ],
    ])->assertForbidden();
});

it('exporte un constat de dépréciation en PDF', function () {
    [$user, $agence, $article] = creerContexteDepreciation();

    $this->actingAs($user)->postJson('/depreciations', [
        'entrepot_id' => $agence->id,
        'date_constat' => now()->toDateString(),
        'lignes' => [
            ['article_id' => $article->id, 'quantite' => 2, 'taux' => 50],
        ],
    ])->assertCreated();

    $depreciation = Depreciation::query()->firstOrFail();

    $response = $this->actingAs($user)->get("/depreciations/{$depreciation->id}/pdf");

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('pdf');
});

it('gère les types de dépréciation et leurs comptes comptables', function () {
    [$user] = creerContexteDepreciation();

    $this->actingAs($user)->postJson('/types-depreciations', [
        'code' => 'test special',
        'libelle' => 'Test spécial',
        'taux_defaut' => 15,
        'compte_charge' => '6813',
        'compte_provision' => '391',
        'compte_reprise' => '7813',
        'actif' => true,
        'ordre' => 10,
    ])->assertCreated();

    $type = TypeDepreciation::query()->where('code', 'TEST_SPECIAL')->firstOrFail();

    expect((float) $type->taux_defaut)->toBe(15.0)
        ->and($type->actif)->toBeTrue();

    $this->actingAs($user)->putJson("/types-depreciations/{$type->id}", [
        'code' => 'TEST_SPECIAL',
        'libelle' => 'Test modifié',
        'taux_defaut' => 25,
    ])->assertOk();

    expect($type->fresh()->libelle)->toBe('Test modifié');

    $this->actingAs($user)->deleteJson("/types-depreciations/{$type->id}")->assertOk();
    expect(TypeDepreciation::query()->where('code', 'TEST_SPECIAL')->exists())->toBeFalse();
});
