<?php

use App\Models\CompteStandard;
use App\Models\PlanComptable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerComptesPourFiltreClasse(): void
{
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-CLASSE-'.uniqid(),
        'nom' => 'Plan comptable filtre classe',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    foreach ([
        ['10100000', 'Capital social', 'passif'],
        ['60100000', 'Achats de marchandises', 'charge'],
        ['60200000', 'Achats de matières', 'charge'],
        ['70100000', 'Ventes de marchandises', 'produit'],
    ] as [$numero, $libelle, $type]) {
        CompteStandard::query()->create([
            'plan_standard_id' => $plan->id,
            'numero' => $numero,
            'libelle' => $libelle,
            'type' => $type,
            'niveau' => strlen($numero),
        ]);
    }
}

it('filtre les comptes standards par classe', function (): void {
    creerComptesPourFiltreClasse();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?classe=6')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.numero', '60100000')
        ->assertJsonPath('data.1.numero', '60200000');
});

it('combine le filtre classe avec le type et la recherche', function (): void {
    creerComptesPourFiltreClasse();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?classe=6&type=charge&search=matières')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.numero', '60200000');
});

it('ignore une classe invalide sans bloquer la requête', function (): void {
    creerComptesPourFiltreClasse();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?classe=abc')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 4);
});

it('recommence la pagination avec le nombre de lignes demandé', function (): void {
    creerComptesPourFiltreClasse();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?per_page=20')
        ->assertSuccessful()
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('meta.total', 4);

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?per_page=2')
        ->assertSuccessful()
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonCount(2, 'data');
});

it('affiche tous les comptes filtrés sans pagination', function (): void {
    creerComptesPourFiltreClasse();

    $this->getJson('/api/parametres-comptables-gescom/all-comptes-standards?classe=6&all=1&per_page=1')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 1)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonCount(2, 'data');
});
