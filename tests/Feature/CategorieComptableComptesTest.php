<?php

use App\Models\CategorieComptable;
use App\Models\CompteStandard;
use App\Models\PlanComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerComptesPourCategories(): array
{
    $user = User::factory()->create();
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-CATEGORIES-'.uniqid(),
        'nom' => 'Plan comptable catégories',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    $comptes = [
        ['10', 'Capital', 'passif'],
        ['101', 'Capital social', 'passif'],
        ['21', 'Immobilisations incorporelles', 'actif'],
        ['28', 'Amortissements', 'actif'],
        ['401', 'Fournisseurs', 'passif'],
        ['411', 'Clients', 'actif'],
        ['4111', 'Clients particuliers', 'actif'],
        ['42', 'Personnel', 'passif'],
        ['4457', 'TVA facturée', 'passif'],
        ['521', 'Banques locales', 'tresorerie'],
        ['571', 'Caisse', 'tresorerie'],
        ['60', 'Achats', 'charge'],
        ['601', 'Achats de marchandises', 'charge'],
        ['64', 'Impôts et taxes', 'charge'],
        ['70', 'Ventes', 'produit'],
        ['701', 'Ventes de marchandises', 'produit'],
    ];

    foreach ($comptes as [$numero, $libelle, $type]) {
        CompteStandard::query()->create([
            'plan_standard_id' => $plan->id,
            'numero' => $numero,
            'libelle' => $libelle,
            'type' => $type,
            'niveau' => strlen($numero),
        ]);
    }

    return ['user' => $user, 'plan' => $plan];
}

function categorieParCode(string $code): CategorieComptable
{
    return CategorieComptable::query()->where('code', $code)->firstOrFail();
}

it('expose les catégories système avec leur compte de base', function (): void {
    $donnees = creerComptesPourCategories();

    $response = $this->actingAs($donnees['user'])->getJson('/categorie-comptables')
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    $categories = collect($response->json('data'));

    $cl1 = $categories->firstWhere('code', 'CL1');
    $clt = $categories->firstWhere('code', 'CLT');
    $ach = $categories->firstWhere('code', 'ACH');

    expect($cl1)->not->toBeNull()
        ->and($cl1['compte_base_numero'])->toBe('10')
        ->and($cl1['compte_base']['numero'])->toBe('10')
        ->and($cl1['compte_base']['libelle'])->toBe('Capital')
        ->and($clt['compte_base_numero'])->toBe('411')
        ->and($ach['compte_base_numero'])->toBe('60')
        ->and($cl1['is_system'])->toBeTrue();
});

it('permet de modifier uniquement le compte de base d’une catégorie système', function (): void {
    $donnees = creerComptesPourCategories();
    $cl1 = categorieParCode('CL1');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$cl1->id}", [
            'compte_base_numero' => '101',
        ])
        ->assertSuccessful()
        ->assertJsonPath('data.compte_base_numero', '101')
        ->assertJsonPath('data.code', 'CL1');

    expect($cl1->fresh()->compte_base_numero)->toBe('101')
        ->and($cl1->fresh()->libelle)->toBe('Comptes de capitaux');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$cl1->id}", [
            'code' => 'CLX',
            'libelle' => 'Libellé modifié',
            'compte_base_numero' => '10',
        ])
        ->assertUnprocessable();

    expect($cl1->fresh()->code)->toBe('CL1')
        ->and($cl1->fresh()->libelle)->toBe('Comptes de capitaux');
});

it('crée et modifie une catégorie personnalisée avec son compte de base', function (): void {
    $donnees = creerComptesPourCategories();

    $response = $this->actingAs($donnees['user'])
        ->postJson('/categorie-comptables', [
            'code' => 'cl10',
            'libelle' => 'Comptes de liaison',
            'nature' => 'actif',
            'compte_base_numero' => '21',
            'is_active' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'CL10')
        ->assertJsonPath('data.compte_base_numero', '21')
        ->assertJsonPath('data.compte_base.numero', '21')
        ->assertJsonPath('data.is_system', false);

    $id = $response->json('data.id');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$id}", [
            'code' => 'CL10',
            'libelle' => 'Comptes de liaison modifiés',
            'nature' => 'passif',
            'compte_base_numero' => '10',
            'is_active' => false,
        ])
        ->assertSuccessful()
        ->assertJsonPath('data.libelle', 'Comptes de liaison modifiés')
        ->assertJsonPath('data.compte_base_numero', '10')
        ->assertJsonPath('data.is_active', false);

    $this->actingAs($donnees['user'])
        ->postJson('/categorie-comptables', [
            'code' => 'CL11',
            'libelle' => 'Compte de base inexistant',
            'compte_base_numero' => '999999',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('compte_base_numero');
});

it('rattache et détache des comptes à une catégorie', function (): void {
    $donnees = creerComptesPourCategories();
    $clt = categorieParCode('CLT');
    $frs = categorieParCode('FRS');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$clt->id}/comptes", [
            'numeros' => ['411', '4111'],
        ])
        ->assertSuccessful()
        ->assertJsonCount(2, 'data');

    expect(CompteStandard::where('numero', '411')->first()->categorie_comptable_uuid)->toBe($clt->uuid)
        ->and(CompteStandard::where('numero', '4111')->first()->categorie_comptable_uuid)->toBe($clt->uuid);

    $this->actingAs($donnees['user'])
        ->getJson("/categorie-comptables/{$clt->id}/comptes")
        ->assertSuccessful()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('categorie.comptes_count', 2);

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$frs->id}/comptes", [
            'numeros' => ['411'],
        ])
        ->assertSuccessful();

    expect(CompteStandard::where('numero', '411')->first()->categorie_comptable_uuid)->toBe($frs->uuid)
        ->and(CompteStandard::where('numero', '4111')->first()->categorie_comptable_uuid)->toBe($clt->uuid);

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$clt->id}/comptes", [
            'numeros' => [],
        ])
        ->assertSuccessful()
        ->assertJsonCount(0, 'data');

    expect(CompteStandard::where('numero', '4111')->first()->categorie_comptable_uuid)->toBeNull()
        ->and(CompteStandard::where('numero', '411')->first()->categorie_comptable_uuid)->toBe($frs->uuid);

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$clt->id}/comptes", [
            'numeros' => ['compte-inexistant'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('numeros.0');
});

it('réinitialise les catégories et rattachements aux paramètres par défaut', function (): void {
    $donnees = creerComptesPourCategories();
    $cl1 = categorieParCode('CL1');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$cl1->id}", [
            'compte_base_numero' => '101',
        ])
        ->assertSuccessful();

    $creation = $this->actingAs($donnees['user'])
        ->postJson('/categorie-comptables', [
            'code' => 'CL10',
            'libelle' => 'Catégorie personnalisée',
            'nature' => 'actif',
            'compte_base_numero' => '10',
        ])
        ->assertCreated();

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$creation->json('data.id')}/comptes", [
            'numeros' => ['411', '4111', '701'],
        ])
        ->assertSuccessful();

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$cl1->id}/comptes", [
            'numeros' => ['10'],
        ])
        ->assertSuccessful();

    $categories = $this->actingAs($donnees['user'])
        ->postJson('/categorie-comptables/reinitialiser')
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->json('data');

    expect(CategorieComptable::where('code', 'CL10')->exists())->toBeFalse()
        ->and(categorieParCode('CL1')->compte_base_numero)->toBe('10')
        ->and(categorieParCode('CL1')->libelle)->toBe('Comptes de capitaux');

    expect(CompteStandard::where('numero', '10')->first()->categorie_comptable_uuid)->toBe(categorieParCode('CL1')->uuid)
        ->and(CompteStandard::where('numero', '101')->first()->categorie_comptable_uuid)->toBe(categorieParCode('CL1')->uuid);

    $attendus = [
        '21' => 'CL2',
        '28' => 'AMO',
        '401' => 'FRS',
        '411' => 'CLT',
        '4111' => 'CLT',
        '42' => 'PER',
        '4457' => 'TVA',
        '521' => 'BQE',
        '571' => 'CAI',
        '601' => 'ACH',
        '64' => 'IMP',
        '701' => 'VTE',
    ];

    foreach ($attendus as $numero => $code) {
        expect(CompteStandard::where('numero', $numero)->first()->categorie_comptable_uuid)
            ->toBe(categorieParCode($code)->uuid);
    }

    expect(collect($categories)->firstWhere('code', 'CL10'))->toBeNull();
});

it('détecte automatiquement la catégorie d’un compte à partir de son numéro', function (): void {
    $donnees = creerComptesPourCategories();

    $this->actingAs($donnees['user'])
        ->getJson('/categorie-comptables/suggestion?numero=40100000')
        ->assertSuccessful()
        ->assertJsonPath('data.code', 'FRS')
        ->assertJsonPath('data.compte_base_numero', '401')
        ->assertJsonPath('data.uuid', categorieParCode('FRS')->uuid);

    $this->actingAs($donnees['user'])
        ->getJson('/categorie-comptables/suggestion?numero=41100000')
        ->assertSuccessful()
        ->assertJsonPath('data.code', 'CLT');

    $this->actingAs($donnees['user'])
        ->getJson('/categorie-comptables/suggestion?numero=60100000')
        ->assertSuccessful()
        ->assertJsonPath('data.code', 'ACH');

    $this->actingAs($donnees['user'])
        ->getJson('/categorie-comptables/suggestion?numero=57100000')
        ->assertSuccessful()
        ->assertJsonPath('data.code', 'CAI');

    $this->actingAs($donnees['user'])
        ->getJson('/categorie-comptables/suggestion?numero=00000000')
        ->assertSuccessful()
        ->assertJsonPath('data', null);
});

it('définit les caractéristiques d’une catégorie et les applique aux comptes rattachés', function (): void {
    $donnees = creerComptesPourCategories();
    $ach = categorieParCode('ACH');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$ach->id}/comptes", [
            'numeros' => ['60', '601'],
        ])
        ->assertSuccessful();

    expect(CompteStandard::where('numero', '60')->first()->reporter_solde)->toBeFalse()
        ->and(CompteStandard::where('numero', '60')->first()->saisie_analytique)->toBeFalse();

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$ach->id}", [
            'compte_base_numero' => '60',
            'reporter_solde' => true,
            'saisie_analytique' => true,
        ])
        ->assertSuccessful()
        ->assertJsonPath('data.reporter_solde', true)
        ->assertJsonPath('data.saisie_analytique', true);

    expect(CompteStandard::where('numero', '60')->first()->reporter_solde)->toBeTrue()
        ->and(CompteStandard::where('numero', '60')->first()->saisie_analytique)->toBeTrue()
        ->and(CompteStandard::where('numero', '601')->first()->reporter_solde)->toBeTrue()
        ->and(CompteStandard::where('numero', '601')->first()->saisie_analytique)->toBeTrue()
        ->and(CompteStandard::where('numero', '10')->first()->reporter_solde)->toBeFalse();

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$ach->id}/comptes", [
            'numeros' => ['60'],
        ])
        ->assertSuccessful();

    expect(CompteStandard::where('numero', '60')->first()->reporter_solde)->toBeTrue()
        ->and(CompteStandard::where('numero', '60')->first()->saisie_analytique)->toBeTrue();
});

it('fait hériter les caractéristiques de la catégorie aux comptes rattachés lors de l’ajout et de la création', function (): void {
    $donnees = creerComptesPourCategories();
    $ach = categorieParCode('ACH');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$ach->id}", [
            'compte_base_numero' => '60',
            'reporter_solde' => true,
            'saisie_analytique' => true,
        ])
        ->assertSuccessful();

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$ach->id}/comptes", [
            'numeros' => ['601'],
        ])
        ->assertSuccessful();

    expect(CompteStandard::where('numero', '601')->first()->reporter_solde)->toBeTrue()
        ->and(CompteStandard::where('numero', '601')->first()->saisie_analytique)->toBeTrue();

    $this->actingAs($donnees['user'])
        ->postJson('/api/parametres-comptables-gescom/comptes-standards', [
            'plan_standard_id' => $donnees['plan']->id,
            'numero' => '60200000',
            'libelle' => 'Achats divers',
            'categorie_comptable_uuid' => $ach->uuid,
        ])
        ->assertCreated()
        ->assertJsonPath('data.reporter_solde', true)
        ->assertJsonPath('data.saisie_analytique', true);
});

it('réinitialise les caractéristiques des catégories et des comptes par défaut', function (): void {
    $donnees = creerComptesPourCategories();
    $ach = categorieParCode('ACH');

    $this->actingAs($donnees['user'])
        ->putJson("/categorie-comptables/{$ach->id}", [
            'compte_base_numero' => '60',
            'reporter_solde' => true,
            'saisie_analytique' => true,
        ])
        ->assertSuccessful();

    $this->actingAs($donnees['user'])
        ->postJson('/categorie-comptables/reinitialiser')
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    $achReinitialisee = categorieParCode('ACH');

    expect($achReinitialisee->reporter_solde)->toBeFalse()
        ->and($achReinitialisee->saisie_analytique)->toBeFalse()
        ->and(CompteStandard::where('numero', '601')->first()->reporter_solde)->toBeFalse()
        ->and(CompteStandard::where('numero', '601')->first()->saisie_analytique)->toBeFalse();
});
