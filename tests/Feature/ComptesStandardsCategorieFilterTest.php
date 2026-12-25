<?php

use App\Models\CategorieComptable;
use App\Models\CompteStandard;
use App\Models\PlanComptable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerDonneesPourFiltreCategorie(): array
{
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-CATEGORIE-'.uniqid(),
        'nom' => 'Plan comptable filtre catégorie',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    $clients = CategorieComptable::query()->firstOrCreate(
        ['code' => 'CLT'],
        [
            'libelle' => 'Comptes clients',
            'nature' => 'actif',
            'is_system' => true,
            'is_active' => true,
        ]
    );

    $fournisseurs = CategorieComptable::query()->firstOrCreate(
        ['code' => 'FRS'],
        [
            'libelle' => 'Comptes fournisseurs',
            'nature' => 'passif',
            'is_system' => true,
            'is_active' => true,
        ]
    );

    foreach ([
        ['41100000', 'Clients', 'actif', $clients->uuid],
        ['41600000', 'Clients douteux', 'actif', $clients->uuid],
        ['40100000', 'Fournisseurs', 'passif', $fournisseurs->uuid],
        ['60100000', 'Achats de marchandises', 'charge', null],
    ] as [$numero, $libelle, $type, $categorieUuid]) {
        CompteStandard::query()->create([
            'plan_standard_id' => $plan->id,
            'numero' => $numero,
            'libelle' => $libelle,
            'type' => $type,
            'niveau' => strlen($numero),
            'categorie_comptable_uuid' => $categorieUuid,
        ]);
    }

    return ['plan' => $plan, 'clients' => $clients, 'fournisseurs' => $fournisseurs];
}

it('filtre les comptes standards par catégorie comptable', function (): void {
    $donnees = creerDonneesPourFiltreCategorie();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?categorie='.$donnees['clients']->uuid)
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.numero', '41100000')
        ->assertJsonPath('data.0.categorie_comptable.code', 'CLT')
        ->assertJsonPath('data.1.numero', '41600000');
});

it('filtre les comptes standards par code de catégorie', function (): void {
    creerDonneesPourFiltreCategorie();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?categorie=FRS')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.numero', '40100000');
});

it('filtre les comptes standards sans catégorie', function (): void {
    creerDonneesPourFiltreCategorie();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?categorie=aucune')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.numero', '60100000');
});

it('combine le filtre catégorie avec la recherche et la classe', function (): void {
    creerDonneesPourFiltreCategorie();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?categorie=CLT&classe=4&search=douteux')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.numero', '41600000');
});

it('retourne zéro résultat pour une catégorie inconnue', function (): void {
    creerDonneesPourFiltreCategorie();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?categorie=inconnue')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 0)
        ->assertJsonCount(0, 'data');
});

it('enregistre la catégorie comptable à la création et à la modification', function (): void {
    $donnees = creerDonneesPourFiltreCategorie();

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '41200000',
        'libelle' => 'Clients particuliers',
        'categorie_comptable_uuid' => $donnees['clients']->uuid,
    ])
        ->assertCreated()
        ->assertJsonPath('data.categorie_comptable_uuid', $donnees['clients']->uuid);

    $this->putJson('/api/parametres-comptables-gescom/comptes-standards/41200000', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '41200000',
        'libelle' => 'Clients particuliers',
        'categorie_comptable_uuid' => $donnees['fournisseurs']->uuid,
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.categorie_comptable_uuid', $donnees['fournisseurs']->uuid);

    expect(CompteStandard::where('numero', '41200000')->first()->categorie_comptable_uuid)
        ->toBe($donnees['fournisseurs']->uuid);

    $this->putJson('/api/parametres-comptables-gescom/comptes-standards/41200000', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '41200000',
        'libelle' => 'Clients particuliers',
        'categorie_comptable_uuid' => null,
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.categorie_comptable_uuid', null);
});

it('refuse une catégorie comptable inexistante', function (): void {
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-CATEGORIE-INVALIDE-'.uniqid(),
        'nom' => 'Plan comptable catégorie invalide',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards', [
        'plan_standard_id' => $plan->id,
        'numero' => '41300000',
        'libelle' => 'Clients divers',
        'categorie_comptable_uuid' => '00000000-0000-0000-0000-000000000000',
    ])->assertUnprocessable();
});
