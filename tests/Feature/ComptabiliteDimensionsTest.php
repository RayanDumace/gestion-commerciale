<?php

use App\Models\Budget;
use App\Models\Immobilisation;
use App\Models\ParametreComptable;
use App\Models\User;
use App\Services\EcritureService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('synchronise exercice et périodes depuis les paramètres généraux', function () {
    $user = User::factory()->create();
    $parametre = ParametreComptable::current();

    $payload = [
        'longueur_compte_general' => $parametre->longueur_compte_general,
        'longueur_compte_analytique' => $parametre->longueur_compte_analytique,
        'longueur_compte_auxiliaire' => $parametre->longueur_compte_auxiliaire,
        'monnaie_nom' => $parametre->monnaie_nom,
        'monnaie_sigle' => $parametre->monnaie_sigle,
        'monnaie_code_iso' => $parametre->monnaie_code_iso,
        'monnaie_decimales_active' => $parametre->monnaie_decimales_active,
        'monnaie_decimales' => $parametre->monnaie_decimales,
        'exercice_debut' => '2026-01-01',
        'exercice_fin' => '2026-12-31',
    ];

    $this->actingAs($user)->putJson('/parametres-comptables', $payload)->assertOk();

    $this->assertDatabaseHas('exercices_comptables', ['date_debut' => '2026-01-01 00:00:00', 'statut' => 'ouvert']);
    $this->assertDatabaseCount('periodes_comptables', 12);
});

it('refuse une écriture hors exercice configuré', function () {
    $user = User::factory()->create();
    $parametre = ParametreComptable::current();
    $this->actingAs($user)->putJson('/parametres-comptables', [
        'longueur_compte_general' => $parametre->longueur_compte_general,
        'longueur_compte_analytique' => $parametre->longueur_compte_analytique,
        'longueur_compte_auxiliaire' => $parametre->longueur_compte_auxiliaire,
        'monnaie_nom' => $parametre->monnaie_nom,
        'monnaie_sigle' => $parametre->monnaie_sigle,
        'monnaie_code_iso' => $parametre->monnaie_code_iso,
        'monnaie_decimales_active' => $parametre->monnaie_decimales_active,
        'monnaie_decimales' => $parametre->monnaie_decimales,
        'exercice_debut' => '2026-01-01',
        'exercice_fin' => '2026-12-31',
    ])->assertOk();

    expect(fn () => app(EcritureService::class)->enregistrerLot([[
        'date' => '2025-06-01',
        'libelle' => 'Hors exercice',
        'journal_code' => 'OD',
        'lignes' => [
            ['compte' => '41100000', 'libelle' => 'Client', 'debit' => 100, 'credit' => 0],
            ['compte' => '70700000', 'libelle' => 'Vente', 'debit' => 0, 'credit' => 100],
        ],
    ]]))->toThrow(RuntimeException::class);
});

it('crée les dimensions auxiliaire analytique budget immobilisation', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->postJson('/comptabilite/dimensions/auxiliaires', [
        'type_tiers' => 'client', 'code' => 'CL001', 'compte_collectif' => '411', 'intitule' => 'Client A',
    ])->assertCreated()->assertJsonPath('data.code', 'CL001');

    $axe = $this->postJson('/comptabilite/dimensions/analytique/axes', ['code' => 'AXE1', 'libelle' => 'Activité'])->assertCreated()->json('data');
    $this->postJson('/comptabilite/dimensions/analytique/sections', ['axe_uuid' => $axe['uuid'], 'code' => 'SEC1', 'libelle' => 'Production'])->assertCreated();

    $budget = $this->postJson('/comptabilite/dimensions/budgets', ['code' => 'B2026', 'libelle' => 'Budget 2026'])->assertCreated()->json('data');
    $this->postJson('/comptabilite/dimensions/budgets/'.$budget['id'].'/lignes', ['compte' => '60100000', 'periode' => '2026-01', 'montant_prevu' => 100000])->assertCreated();

    $immo = $this->postJson('/comptabilite/dimensions/immobilisations', [
        'code' => 'IMO001', 'libelle' => 'Ordinateur', 'compte_immobilisation' => '244100', 'compte_amortissement' => '284410', 'compte_dotation' => '681300',
        'date_acquisition' => '2026-01-01', 'date_mise_en_service' => '2026-01-01', 'valeur_brute' => 1200000, 'valeur_residuelle' => 0, 'duree_mois' => 12,
    ])->assertCreated()->json('data');

    expect(Budget::count())->toBe(1);
    expect(Immobilisation::find($immo['id'])->amortissements()->count())->toBe(12);
    $this->getJson('/comptabilite/dimensions/etats-financiers')->assertOk()->assertJsonPath('success', true);
});
