<?php

use App\Models\CompteStandard;
use App\Models\PlanComptable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerComptePourVerification(string $numero, string $libelle): CompteStandard
{
    $plan = PlanComptable::query()->create([
        'code' => 'PLAN-VERIF-'.uniqid(),
        'nom' => 'Plan comptable de vérification',
        'pays' => 'Cameroun',
        'version' => '1.0',
    ]);

    return CompteStandard::query()->create([
        'plan_standard_id' => $plan->id,
        'numero' => $numero,
        'libelle' => $libelle,
        'type' => 'charge',
        'niveau' => strlen($numero),
    ]);
}

it('signale un compte existant avec son libellé', function (): void {
    creerComptePourVerification('60100000', 'Achats de marchandises');

    $this->getJson('/api/parametres-comptables-gescom/comptes-standards/verifier?numero=60100000')
        ->assertSuccessful()
        ->assertJsonPath('exists', true)
        ->assertJsonPath('compte.numero', '60100000')
        ->assertJsonPath('compte.libelle', 'Achats de marchandises');
});

it('indique qu’un numéro est libre', function (): void {
    creerComptePourVerification('60100000', 'Achats de marchandises');

    $this->getJson('/api/parametres-comptables-gescom/comptes-standards/verifier?numero=60200000')
        ->assertSuccessful()
        ->assertJsonPath('exists', false)
        ->assertJsonPath('compte', null);
});

it('ignore les caractères non numériques du numéro recherché', function (): void {
    creerComptePourVerification('60100000', 'Achats de marchandises');

    $this->getJson('/api/parametres-comptables-gescom/comptes-standards/verifier?numero=60-10-00-00')
        ->assertSuccessful()
        ->assertJsonPath('exists', true)
        ->assertJsonPath('compte.numero', '60100000');
});
