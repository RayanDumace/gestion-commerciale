<?php

use App\Models\TauxTva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function tauxTvaErpAdmin(): User
{
    return User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
}

it('crée un taux de taxe avec les paramètres ERP complets', function (): void {
    $admin = tauxTvaErpAdmin();

    $this->actingAs($admin)
        ->postJson('/taux', [
            'code' => 'TVA-STD01',
            'libelle' => 'TVA standard 19,25',
            'description' => 'Taux normal',
            'type_tva' => 'standard',
            'categorie_taxe' => 'tva',
            'nature_calcul' => 'pourcentage',
            'taux_tva' => 19.25,
            'action_taxe' => 'collectee',
            'regime_tva' => 'debit',
            'taux_assujettissement' => 100,
            'perimetre' => 'national',
            'actif' => true,
            'compte_taxe_numero' => '4457',
            'compte_taxe_libelle' => 'TVA collectée',
            'comptes_application' => [
                ['numero' => '701', 'libelle' => 'Ventes de marchandises'],
                ['numero' => '706', 'libelle' => 'Prestations de services'],
            ],
        ])
        ->assertCreated()
        ->assertJsonPath('code', 'TVA-STD01')
        ->assertJsonPath('categorie_taxe', 'tva')
        ->assertJsonPath('nature_calcul', 'pourcentage')
        ->assertJsonPath('action_taxe', 'collectee')
        ->assertJsonPath('perimetre', 'national')
        ->assertJsonPath('compte_taxe_numero', '4457');

    $taux = TauxTva::query()->where('code', 'TVA-STD01')->firstOrFail();

    expect($taux->categorie_taxe)->toBe('tva')
        ->and($taux->nature_calcul)->toBe('pourcentage')
        ->and((float) $taux->taux_assujettissement)->toBe(100.0)
        ->and($taux->comptes_application)->toHaveCount(2)
        ->and($taux->comptes_application[0]['numero'])->toBe('701')
        ->and($taux->compte_comptable)->toBe('4457');
});

it('met à jour un taux de taxe avec un calcul en montant fixe', function (): void {
    $admin = tauxTvaErpAdmin();

    $taux = TauxTva::query()->create([
        'code' => 'TIM-01',
        'libelle' => 'Droit de timbre',
        'taux_tva' => 0,
        'type_tva' => 'standard',
        'categorie_taxe' => 'droit_timbre',
        'nature_calcul' => 'pourcentage',
        'actif' => true,
    ]);

    $this->actingAs($admin)
        ->putJson("/taux/{$taux->uuid}", [
            'code' => 'TIM-01',
            'libelle' => 'Droit de timbre fixe',
            'type_tva' => 'standard',
            'categorie_taxe' => 'droit_timbre',
            'nature_calcul' => 'montant_fixe',
            'taux_tva' => 0,
            'montant_fixe' => 1500,
            'action_taxe' => 'les_deux',
            'regime_tva' => 'encaissement',
            'taux_assujettissement' => 100,
            'perimetre' => 'local',
            'actif' => true,
            'comptes_application' => [
                ['numero' => '708', 'libelle' => 'Produits divers'],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('nature_calcul', 'montant_fixe')
        ->assertJsonPath('action_taxe', 'les_deux')
        ->assertJsonPath('regime_tva', 'encaissement')
        ->assertJsonPath('perimetre', 'local');

    $taux->refresh();

    expect($taux->nature_calcul)->toBe('montant_fixe')
        ->and((float) $taux->montant_fixe)->toBe(1500.0)
        ->and($taux->action_taxe)->toBe('les_deux')
        ->and($taux->regime_tva)->toBe('encaissement')
        ->and($taux->comptes_application)->toHaveCount(1);
});

it('génère un code adapté à la catégorie de taxe', function (): void {
    $admin = tauxTvaErpAdmin();

    TauxTva::query()->create([
        'code' => 'RTS-01',
        'libelle' => 'Retenue salaire existante',
        'taux_tva' => 0,
        'type_tva' => 'standard',
        'categorie_taxe' => 'retenue_salaire',
        'nature_calcul' => 'pourcentage',
        'actif' => true,
    ]);

    $this->actingAs($admin)
        ->postJson('/taux/generer-code', [
            'categorie_taxe' => 'retenue_salaire',
        ])
        ->assertOk()
        ->assertJsonPath('code', 'RTS-02');
});

it('rejette une catégorie de taxe inconnue', function (): void {
    $admin = tauxTvaErpAdmin();

    $this->actingAs($admin)
        ->postJson('/taux', [
            'code' => 'BAD-01',
            'libelle' => 'Taxe invalide',
            'type_tva' => 'standard',
            'categorie_taxe' => 'inconnue',
            'taux_tva' => 10,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['categorie_taxe']);
});
