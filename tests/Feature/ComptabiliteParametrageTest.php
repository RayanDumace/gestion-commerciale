<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('expose les nouveaux menus comptables dans Accueil', function () {
    $accueil = file_get_contents(resource_path('js/pages/Accueil.vue'));
    expect($accueil)
        ->toContain("\"Modèles d'écritures\": 'ComptaModelesEcritures'")
        ->toContain("'Règles automatiques': 'ComptaReglesComptabilisation'")
        ->toContain("'Taux de change': 'ComptaDevisesTaux'")
        ->toContain("'Comptes auxiliaires & tiers': 'ComptaAuxiliaires'")
        ->toContain("'Analytique': 'ComptaAnalytique'")
        ->toContain("'Budgets': 'ComptaBudgets'")
        ->toContain("'Immobilisations': 'ComptaImmobilisations'")
        ->toContain("'Clôture & périodes': 'ComptaCloturePeriodes'")
        ->not->toContain("'Taxes & TVA': 'ComptaTaxes'")
        ->not->toContain("'Journaux comptables': 'ComptaJournaux'");
});

it('gère modèles, règles, taux de change et départements', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->postJson('/comptabilite/parametrage/modeles-ecritures', [
        'code' => 'VTE_STD', 'libelle' => 'Vente standard', 'journal_code' => 'VTE',
        'lignes' => [
            ['compte' => '411000', 'sens' => 'debit', 'libelle' => 'Client'],
            ['compte' => '707000', 'sens' => 'credit', 'libelle' => 'Vente'],
        ],
    ])->assertCreated();

    $this->postJson('/comptabilite/parametrage/regles', ['cle' => 'compte_tva_collectee', 'valeur' => '4431', 'description' => 'TVA collectée'])->assertOk();
    $this->getJson('/comptabilite/parametrage/regles')->assertOk()->assertJsonPath('success', true);

    $this->postJson('/comptabilite/parametrage/taux-changes', ['devise_source' => 'XAF', 'devise_cible' => 'EUR', 'taux' => 655.957, 'date_effet' => '2026-01-01'])->assertCreated();
    $this->postJson('/comptabilite/parametrage/departements', ['code' => 'ADM', 'libelle' => 'Administration', 'type' => 'departement'])->assertCreated();
    $this->getJson('/comptabilite/parametrage/exercices')->assertOk();
});
