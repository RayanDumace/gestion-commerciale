<?php

use App\Models\ParametreComptable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

it('expose Paramètres Généraux dans le sous-menu Comptabilité avec sa vue dédiée', function (): void {
    $accueil = file_get_contents(resource_path('js/pages/Accueil.vue'));
    $permissions = file_get_contents(resource_path('js/utils/menuPermissions.js'));
    $structureDesComptes = file_get_contents(resource_path('js/components/viewsExSafe/ParametreComptable.vue'));

    expect($accueil)
        ->toContain("children: ['Tableau de bord comptable', 'Paramètres Généraux', 'Structure des comptes', 'Plan comptable']")
        ->toContain("'Paramètres Généraux': 'ParametresGeneraux'")
        ->toContain("'Tableau de bord comptable': 'TableauBordComptable'");

    expect($permissions)->toContain("'Paramètres Généraux': ['view.parametre_societe'");

    expect($structureDesComptes)->not->toContain('Paramètres Généraux');

    expect(file_exists(resource_path('js/components/viewsExSafe/ParametresGeneraux.vue')))->toBeTrue();
    expect(file_exists(resource_path('js/pages/ParametresGeneraux.vue')))->toBeTrue();
});

it('rend la page Inertia dédiée Paramètres Généraux', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/parametres-generaux')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('ParametresGeneraux'));
});

it('enregistre la période de l’exercice via les paramètres comptables', function (): void {
    $user = User::factory()->create();
    $parametre = ParametreComptable::current();

    $this->actingAs($user)
        ->getJson('/parametres-comptables')
        ->assertOk()
        ->assertJsonPath('data.exercice_debut', '')
        ->assertJsonPath('data.exercice_fin', '');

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

    $this->actingAs($user)
        ->putJson('/parametres-comptables', $payload)
        ->assertOk()
        ->assertJsonPath('data.exercice_debut', '2026-01-01')
        ->assertJsonPath('data.exercice_fin', '2026-12-31');

    expect($parametre->fresh()->exercice_debut->format('Y-m-d'))->toBe('2026-01-01');
    expect($parametre->fresh()->exercice_fin->format('Y-m-d'))->toBe('2026-12-31');

    $this->actingAs($user)
        ->putJson('/parametres-comptables', [...$payload, 'exercice_fin' => '2025-12-31'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('exercice_fin');
});
