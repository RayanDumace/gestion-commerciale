<?php

use App\Models\CompteStandard;
use App\Models\PlanComptable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerPlanEtComptesPourModification(): array
{
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-MODIF-'.uniqid(),
        'nom' => 'Plan comptable modification',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    $creer = function (string $numero, string $libelle, ?string $parent = null) use ($plan): CompteStandard {
        return CompteStandard::query()->create([
            'plan_standard_id' => $plan->id,
            'numero' => $numero,
            'libelle' => $libelle,
            'type' => 'passif',
            'niveau' => strlen($numero),
            'parent_numero' => $parent,
        ]);
    };

    $creer('40100000', 'Fournisseurs');
    $creer('40110000', 'Fournisseurs locaux', '40100000');
    $creer('40200000', 'Fournisseurs étrangers');

    return ['plan' => $plan];
}

it('permet de modifier le numéro d’un compte standard et met à jour ses enfants', function (): void {
    $donnees = creerPlanEtComptesPourModification();

    $this->putJson('/api/parametres-comptables-gescom/comptes-standards/40100000', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '40900000',
        'libelle' => 'Fournisseurs modifié',
    ])
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.numero', '40900000')
        ->assertJsonPath('data.libelle', 'Fournisseurs modifié')
        ->assertJsonPath('data.niveau', 8);

    expect(CompteStandard::where('numero', '40100000')->exists())->toBeFalse()
        ->and(CompteStandard::where('numero', '40900000')->first()->libelle)->toBe('Fournisseurs modifié')
        ->and(CompteStandard::where('numero', '40110000')->first()->parent_numero)->toBe('40900000');
});

it('refuse de modifier un compte vers un numéro déjà utilisé', function (): void {
    $donnees = creerPlanEtComptesPourModification();

    $this->putJson('/api/parametres-comptables-gescom/comptes-standards/40100000', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '40200000',
        'libelle' => 'Fournisseurs',
    ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'duplicate')
        ->assertJsonPath('field', 'numero')
        ->assertJsonPath('existing.numero', '40200000');

    expect(CompteStandard::where('numero', '40100000')->exists())->toBeTrue()
        ->and(CompteStandard::where('numero', '40100000')->first()->libelle)->toBe('Fournisseurs');
});

it('refuse un doublon de libellé à la création et à la modification', function (): void {
    $donnees = creerPlanEtComptesPourModification();

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '40300000',
        'libelle' => '  fournisseurs  ',
    ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'duplicate')
        ->assertJsonPath('field', 'libelle')
        ->assertJsonPath('existing.numero', '40100000');

    $this->putJson('/api/parametres-comptables-gescom/comptes-standards/40200000', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '40200000',
        'libelle' => 'FOURNISSEURS',
    ])
        ->assertStatus(409)
        ->assertJsonPath('field', 'libelle')
        ->assertJsonPath('existing.numero', '40100000');

    expect(CompteStandard::where('numero', '40300000')->exists())->toBeFalse()
        ->and(CompteStandard::where('numero', '40200000')->first()->libelle)->toBe('Fournisseurs étrangers');
});

it('vérifie les doublons de numéro et de libellé en ignorant le compte en cours de modification', function (): void {
    creerPlanEtComptesPourModification();

    $this->getJson('/api/parametres-comptables-gescom/comptes-standards/verifier?numero=40100000&libelle=fournisseurs')
        ->assertSuccessful()
        ->assertJsonPath('existe_numero', true)
        ->assertJsonPath('existe_libelle', true)
        ->assertJsonPath('doublon_libelle.numero', '40100000');

    $this->getJson('/api/parametres-comptables-gescom/comptes-standards/verifier?numero=40100000&libelle=fournisseurs&ignorer_numero=40100000')
        ->assertSuccessful()
        ->assertJsonPath('existe_numero', false)
        ->assertJsonPath('existe_libelle', false);

    $this->getJson('/api/parametres-comptables-gescom/comptes-standards/verifier?libelle=FOURNISSEURS%20%C3%A9TRANGERS')
        ->assertSuccessful()
        ->assertJsonPath('existe_libelle', true)
        ->assertJsonPath('doublon_libelle.numero', '40200000');
});

it('refuse un numéro équivalent avec un zéro de plus en fin', function (): void {
    $donnees = creerPlanEtComptesPourModification();

    $this->postJson('/api/parametres-comptables-gescom/comptes-standards', [
        'plan_standard_id' => $donnees['plan']->id,
        'numero' => '401000000',
        'libelle' => 'Autre libellé',
    ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'duplicate')
        ->assertJsonPath('field', 'numero')
        ->assertJsonPath('existing.numero', '40100000');

    $this->getJson('/api/parametres-comptables-gescom/comptes-standards/verifier?numero=401000000')
        ->assertSuccessful()
        ->assertJsonPath('existe_numero', true)
        ->assertJsonPath('compte.numero', '40100000');

    expect(CompteStandard::where('numero', '401000000')->exists())->toBeFalse();
});
