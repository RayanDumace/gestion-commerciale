<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\Client;
use App\Models\Conditionnement;
use App\Models\Proforma;
use App\Models\StockParEntrepot;
use App\Models\User;
use App\Services\ConditionnementResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerAgenceProformaConditionnement(string $suffixe): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-PRO-COND-'.$suffixe,
        'libelle' => 'AGENCE PROFORMA CONDITIONNEMENT '.$suffixe,
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-PRO-COND-'.$suffixe,
        'tel_1' => '600000188',
        'responsable' => 'Responsable test',
        'type_agence' => 'agence',
        'statut' => 'active',
    ]);
}

function creerArticleProformaConditionne(string $suffixe): Article
{
    $bouteille = Conditionnement::query()->create([
        'conditionnement' => 'Bouteilles '.$suffixe,
        'libelle' => 'Btlles',
        'multiplicateur' => 1,
        'actif' => true,
    ]);

    Conditionnement::query()->create([
        'conditionnement' => 'Palettes '.$suffixe,
        'libelle' => 'Palettes',
        'multiplicateur' => 24,
        'sous_conditionnement_id' => $bouteille->id,
        'actif' => true,
    ]);

    ConditionnementResolver::forgetCache();

    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-PRO-COND-'.$suffixe,
        'libelle' => 'Boissons '.$suffixe,
        'conditionnement' => 'Palettes '.$suffixe,
        'actif' => true,
    ]);

    return Article::query()->create([
        'code' => 'ART-PRO-COND-'.$suffixe,
        'nom' => 'VK CONDITIONNE '.$suffixe,
        'categorie_id' => $categorie->id,
        'unite' => 'carton',
        'prix_vente_ht' => 1000,
        'prix_detailant' => 1000,
        'prix_grossiste' => 900,
        'actif' => true,
    ]);
}

/**
 * @return array<string, mixed>
 */
function payloadProformaConditionne(Agence $agence, Client $client, Article $article, string $typeUnite, ?string $unite = null): array
{
    return [
        'client_type' => 'client',
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'acheteur' => 'Acheteur conditionnement',
        'mode_paiement' => 'APRES_VALIDATION',
        'tva_global' => 0,
        'articles' => [
            array_filter([
                'article_id' => $article->id,
                'nom' => 'Nom libre different de l article',
                'quantite' => 2,
                'unite' => $unite,
                'prix_pour' => $typeUnite,
                'type_unite' => $typeUnite,
                'multiplicateur' => $typeUnite === 'pack' ? 24 : 1,
                'prix_vente_ht' => 1000,
                'remise' => 0,
                'taux_tva' => 0,
            ], fn (mixed $valeur): bool => $valeur !== null),
        ],
    ];
}

it('enregistre le conditionnement pack en resolvant l article par son identifiant', function (): void {
    $client = Client::factory()->create();
    $agence = creerAgenceProformaConditionnement('PACK');
    $article = creerArticleProformaConditionne('PACK');
    $utilisateur = User::factory()->create();

    $this->actingAs($utilisateur)
        ->postJson('/proforma', payloadProformaConditionne($agence, $client, $article, 'pack', 'Palettes'))
        ->assertOk();

    $ligne = Proforma::query()->latest('id')->firstOrFail()->lignes()->firstOrFail();

    expect($ligne->article_id)->toBe($article->id)
        ->and($ligne->nom)->toBe($article->nom)
        ->and($ligne->unite)->toBe('Palettes')
        ->and($ligne->type_unite)->toBe('pack')
        ->and((float) $ligne->multiplicateur)->toBe(24.0);
});

it('enregistre le libelle du sous conditionnement lorsqu une ligne est vendue a la piece', function (): void {
    $client = Client::factory()->create();
    $agence = creerAgenceProformaConditionnement('PIECE');
    $article = creerArticleProformaConditionne('PIECE');
    $utilisateur = User::factory()->create();

    $this->actingAs($utilisateur)
        ->postJson('/proforma', payloadProformaConditionne($agence, $client, $article, 'piece'))
        ->assertOk();

    $ligne = Proforma::query()->latest('id')->firstOrFail()->lignes()->firstOrFail();

    expect($ligne->article_id)->toBe($article->id)
        ->and($ligne->unite)->toBe('Btlles')
        ->and($ligne->type_unite)->toBe('piece')
        ->and((float) $ligne->multiplicateur)->toBe(1.0);
});

it('renvoie les metadonnees de conditionnement au rechargement et les conserve en modification', function (): void {
    $client = Client::factory()->create();
    $agence = creerAgenceProformaConditionnement('EDIT');
    $article = creerArticleProformaConditionne('EDIT');
    $utilisateur = User::factory()->create();

    $this->actingAs($utilisateur)
        ->postJson('/proforma', payloadProformaConditionne($agence, $client, $article, 'pack', 'Palettes'))
        ->assertOk();

    $proforma = Proforma::query()->latest('id')->firstOrFail();

    $reponse = $this->actingAs($utilisateur)
        ->getJson('/proforma/'.$proforma->id)
        ->assertOk();

    $ligneAffichee = $reponse->json('articles.0');

    expect($ligneAffichee['article_id'])->toBe($article->id)
        ->and($ligneAffichee['unite'])->toBe('Palettes')
        ->and($ligneAffichee['type_unite'])->toBe('pack')
        ->and((float) $ligneAffichee['multiplicateur'])->toBe(24.0)
        ->and($ligneAffichee['conditionnement_nom'])->toBe('Palettes EDIT')
        ->and($ligneAffichee['conditionnement_libelle'])->toBe('Palettes')
        ->and($ligneAffichee['sous_conditionnement_libelle'])->toBe('Btlles');

    $payloadModification = payloadProformaConditionne($agence, $client, $article, 'pack', $ligneAffichee['unite']);
    $payloadModification['articles'][0]['article_uuid'] = $ligneAffichee['article_uuid'];
    $payloadModification['articles'][0]['multiplicateur'] = $ligneAffichee['multiplicateur'];

    $this->actingAs($utilisateur)
        ->putJson('/proforma/'.$proforma->id, $payloadModification)
        ->assertOk();

    $ligneModifiee = $proforma->fresh()->lignes()->firstOrFail();

    expect($ligneModifiee->article_id)->toBe($article->id)
        ->and($ligneModifiee->unite)->toBe('Palettes')
        ->and($ligneModifiee->type_unite)->toBe('pack')
        ->and((float) $ligneModifiee->multiplicateur)->toBe(24.0);
});

it('affiche le stock de l agence du proforma et non le stock global de l article', function (): void {
    $client = Client::factory()->create();
    $agence = creerAgenceProformaConditionnement('STOCK');
    $article = creerArticleProformaConditionne('STOCK');
    $article->update(['stock_actuel' => 5000]);
    StockParEntrepot::query()->create([
        'article_id' => $article->id,
        'entrepot_id' => $agence->id,
        'stock_actuel' => 120.5,
        'stock_min' => 0,
        'stock_max' => 1000,
        'seuil_alerte' => 0,
    ]);
    $utilisateur = User::factory()->create();

    $this->actingAs($utilisateur)
        ->postJson('/proforma', payloadProformaConditionne($agence, $client, $article, 'piece'))
        ->assertOk();

    $proforma = Proforma::query()->latest('id')->firstOrFail();

    $reponse = $this->actingAs($utilisateur)
        ->getJson('/proforma/'.$proforma->id)
        ->assertOk();

    expect((float) $reponse->json('articles.0.stock_actuel'))->toBe(120.5);
});
