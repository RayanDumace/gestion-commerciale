<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('retourne les KPI du tableau de bord comptable', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/comptabilite/tableau-de-bord')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'filters' => ['exercices', 'journaux', 'agences', 'sections_analytiques'],
            'kpis' => [
                'chiffre_affaires_mois', 'charges_mois', 'resultat_provisoire',
                'solde_banques', 'solde_caisse', 'creances_clients', 'dettes_fournisseurs',
                'factures_a_comptabiliser', 'factures_echues_impayees',
                'ecritures_brouillon', 'ecritures_en_attente', 'ecritures_validees', 'rapprochements_non_termines',
            ],
            'details' => ['banques', 'caisses', 'echeances_fiscales_sociales', 'immobilisations', 'stocks', 'cloture', 'anomalies', 'periode'],
        ]);
});
