<?php

use App\Models\CompteStandard;
use App\Models\PlanComptable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerComptesPourActions(): void
{
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-ACTIONS-'.uniqid(),
        'nom' => 'Plan comptable actions',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    foreach ([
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

it('applique les actions à plusieurs comptes sélectionnés', function (): void {
    creerComptesPourActions();

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards/actions', [
        'numeros' => ['60100000', '70100000'],
        'reporter_solde' => true,
        'saisie_analytique' => true,
    ])
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('updated', 2);

    expect(CompteStandard::where('numero', '60100000')->first()->reporter_solde)->toBeTrue();
    expect(CompteStandard::where('numero', '60100000')->first()->saisie_analytique)->toBeTrue();
    expect(CompteStandard::where('numero', '70100000')->first()->reporter_solde)->toBeTrue();
    expect(CompteStandard::where('numero', '60200000')->first()->reporter_solde)->toBeFalse();
    expect(CompteStandard::where('numero', '60200000')->first()->saisie_analytique)->toBeFalse();
});

it('enregistre la désactivation des options', function (): void {
    creerComptesPourActions();

    CompteStandard::where('numero', '60100000')->update([
        'reporter_solde' => true,
        'saisie_analytique' => true,
    ]);

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards/actions', [
        'numeros' => ['60100000'],
        'reporter_solde' => false,
        'saisie_analytique' => true,
    ])
        ->assertSuccessful()
        ->assertJsonPath('updated', 1);

    $compte = CompteStandard::where('numero', '60100000')->first();

    expect($compte->reporter_solde)->toBeFalse();
    expect($compte->saisie_analytique)->toBeTrue();
});

it('exige au moins un compte sélectionné', function (): void {
    $this->postJson('/api/parametres-comptables-gescom/comptes-standards/actions', [
        'numeros' => [],
        'reporter_solde' => true,
    ])->assertUnprocessable();
});

it('renvoie les sous-comptes de plusieurs comptes sélectionnés', function (): void {
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-HIERARCHIE-'.uniqid(),
        'nom' => 'Plan comptable hiérarchie',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    foreach ([
        ['10', 'Capital', null],
        ['101', 'Capital social', '10'],
        ['1011', 'Capital souscrit', '101'],
        ['102', 'Capital par dotation', '10'],
        ['20', 'Immobilisations', null],
        ['201', 'Frais de développement', '20'],
    ] as [$numero, $libelle, $parent]) {
        CompteStandard::query()->create([
            'plan_standard_id' => $plan->id,
            'numero' => $numero,
            'libelle' => $libelle,
            'type' => 'passif',
            'niveau' => strlen($numero),
            'parent_numero' => $parent,
        ]);
    }

    $response = $this->getJson('/api/parametres-comptables-gescom/comptes-standards/sous-comptes?numeros=10,201')
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    $data = $response->json();

    expect($data['par_numero']['10'])->toEqualCanonicalizing(['10', '101', '1011', '102']);
    expect($data['par_numero']['201'])->toEqualCanonicalizing(['201']);
    expect($data['numeros'])->toEqualCanonicalizing(['10', '101', '1011', '102', '201']);
    expect($data['numeros'])->not->toContain('20');
});

it('enregistre les actions lors de la création individuelle d’un compte', function (): void {
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-CREATION-'.uniqid(),
        'nom' => 'Plan comptable création',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards', [
        'plan_standard_id' => $plan->id,
        'numero' => '60100000',
        'libelle' => 'Achats de marchandises',
        'reporter_solde' => true,
        'saisie_analytique' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.reporter_solde', true)
        ->assertJsonPath('data.saisie_analytique', true);

    $compte = CompteStandard::where('numero', '60100000')->first();

    expect($compte->reporter_solde)->toBeTrue();
    expect($compte->saisie_analytique)->toBeTrue();
});

it('enregistre les actions lors de la modification individuelle d’un compte', function (): void {
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-MODIF-'.uniqid(),
        'nom' => 'Plan comptable modification',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    CompteStandard::query()->create([
        'plan_standard_id' => $plan->id,
        'numero' => '60100000',
        'libelle' => 'Achats de marchandises',
        'type' => 'charge',
        'niveau' => 8,
        'reporter_solde' => false,
        'saisie_analytique' => false,
    ]);

    $this->putJson('/api/parametres-comptables-gescom/comptes-standards/60100000', [
        'plan_standard_id' => $plan->id,
        'numero' => '60100000',
        'libelle' => 'Achats de marchandises modifiés',
        'reporter_solde' => true,
        'saisie_analytique' => false,
    ])
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.reporter_solde', true)
        ->assertJsonPath('data.saisie_analytique', false);

    $compte = CompteStandard::where('numero', '60100000')->first();

    expect($compte->libelle)->toBe('Achats de marchandises modifiés');
    expect($compte->reporter_solde)->toBeTrue();
    expect($compte->saisie_analytique)->toBeFalse();
});

it('enregistre le type global ou détail lors de la création individuelle', function (): void {
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-GLOBAL-'.uniqid(),
        'nom' => 'Plan comptable global',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards', [
        'plan_standard_id' => $plan->id,
        'numero' => '40100000',
        'libelle' => 'Fournisseurs',
        'collectif' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('data.collectif', true);

    expect(CompteStandard::where('numero', '40100000')->first()->collectif)->toBeTrue();

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards', [
        'plan_standard_id' => $plan->id,
        'numero' => '40110000',
        'libelle' => 'Fournisseur A',
    ])
        ->assertCreated()
        ->assertJsonPath('data.collectif', false);

    expect(CompteStandard::where('numero', '40110000')->first()->collectif)->toBeFalse();
});

it('enregistre le type global ou détail lors de la modification individuelle', function (): void {
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-GLOBAL-MODIF-'.uniqid(),
        'nom' => 'Plan comptable global modification',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    CompteStandard::query()->create([
        'plan_standard_id' => $plan->id,
        'numero' => '40100000',
        'libelle' => 'Fournisseurs',
        'type' => 'passif',
        'niveau' => 8,
        'collectif' => false,
    ]);

    $this->putJson('/api/parametres-comptables-gescom/comptes-standards/40100000', [
        'plan_standard_id' => $plan->id,
        'numero' => '40100000',
        'libelle' => 'Fournisseurs',
        'collectif' => true,
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.collectif', true);

    expect(CompteStandard::where('numero', '40100000')->first()->collectif)->toBeTrue();
});

it('applique le type global ou détail aux comptes sélectionnés', function (): void {
    creerComptesPourActions();

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards/actions', [
        'numeros' => ['60100000', '70100000'],
        'collectif' => true,
    ])
        ->assertSuccessful()
        ->assertJsonPath('updated', 2);

    expect(CompteStandard::where('numero', '60100000')->first()->collectif)->toBeTrue();
    expect(CompteStandard::where('numero', '70100000')->first()->collectif)->toBeTrue();
    expect(CompteStandard::where('numero', '60200000')->first()->collectif)->toBeFalse();

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards/actions', [
        'numeros' => ['60100000'],
        'collectif' => false,
    ])
        ->assertSuccessful()
        ->assertJsonPath('updated', 1);

    expect(CompteStandard::where('numero', '60100000')->first()->collectif)->toBeFalse();
    expect(CompteStandard::where('numero', '70100000')->first()->collectif)->toBeTrue();
});

it('conserve le type de compte si l’action groupée ne le précise pas', function (): void {
    creerComptesPourActions();
    CompteStandard::where('numero', '60100000')->update(['collectif' => true]);

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards/actions', [
        'numeros' => ['60100000'],
        'reporter_solde' => true,
    ])
        ->assertSuccessful()
        ->assertJsonPath('updated', 1);

    $compte = CompteStandard::where('numero', '60100000')->first();

    expect($compte->collectif)->toBeTrue();
    expect($compte->reporter_solde)->toBeTrue();
});
