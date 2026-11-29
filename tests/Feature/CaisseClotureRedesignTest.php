<?php

use App\Models\Agence;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\ClotureJournaliere;
use App\Models\MouvementCaisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function clotureAgenceFeature(): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-CLO-TEST',
        'libelle' => 'AGENCE CLOTURE TEST',
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-CLO',
        'tel_1' => '600000097',
        'responsable' => 'Responsable clôture',
        'statut' => 'active',
    ]);
}

function clotureCaisseFeature(Agence $agence): Caisse
{
    return Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'CAISSE CLOTURE TEST',
        'type' => 'principale',
        'solde_initial' => 100000,
        'solde_actuel' => 100000,
        'statut' => 'active',
    ]);
}

function clotureCaissierFeature(Agence $agence): Caissier
{
    return Caissier::query()->create([
        'agence_id' => $agence->id,
        'nom' => 'Caissier',
        'prenom' => 'Clôture',
        'matricule' => 'CAIS-CLO-TEST',
        'telephone' => '600000096',
        'date_affectation' => now()->toDateString(),
    ]);
}

function clotureUtilisateurFeature(): User
{
    return User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
}

it('exposes an automatic date and lazy ten-row closure sections', function (): void {
    $user = clotureUtilisateurFeature();
    $agence = clotureAgenceFeature();
    $caisse = clotureCaisseFeature($agence);
    $caissier = clotureCaissierFeature($agence);
    $date = now()->toDateString();

    foreach (range(1, 12) as $index) {
        MouvementCaisse::query()->create([
            'caisse_id' => $caisse->id,
            'caissier_id' => $caissier->id,
            'type_mouvement' => 'encaissement',
            'montant' => $index * 1000,
            'description' => 'Mouvement clôture '.$index,
            'date_operation' => $date.' 10:00:00',
            'statut' => 'valide',
        ]);
    }

    foreach (range(1, 12) as $index) {
        ClotureJournaliere::query()->create([
            'date_cloture' => $date,
            'agence_id' => $agence->id,
            'caisse_id' => $caisse->id,
            'statut' => 'validee',
            'encaissements' => 1000,
            'decaissements' => 0,
            'solde_initial' => 0,
            'solde_final' => 1000,
            'nombre_mouvements' => 1,
            'date_validation' => now(),
        ]);
    }

    $resume = $this->actingAs($user)->getJson('/api/caisse/cloture?caisse_id='.$caisse->id);

    $resume->assertSuccessful()->assertJsonStructure([
        'date',
        'date_formatee',
        'date_serveur',
        'date_automatique',
        'fenetre' => ['ouverte', 'fermee', 'cloturee', 'statut'],
        'indicateurs' => ['solde_initial', 'encaissements', 'decaissements', 'solde_final'],
        'sections',
        'actions',
    ]);

    $cles = collect($resume->json('sections'))->pluck('cle')->all();

    expect($resume->json('date'))->toBe($date)
        ->and($resume->json('date_automatique'))->toBeTrue()
        ->and($cles)->toContain('synthese', 'factures', 'encaissements', 'decaissements', 'mouvements', 'arrete', 'rapprochements', 'validation', 'ecarts', 'historique');

    $mouvements = $this->actingAs($user)->getJson('/api/caisse/cloture/sections/mouvements?caisse_id='.$caisse->id.'&date='.$date);

    $mouvements->assertSuccessful();

    expect($mouvements->json('data'))->toHaveCount(10)
        ->and($mouvements->json('per_page'))->toBe(10)
        ->and($mouvements->json('total'))->toBe(12)
        ->and($mouvements->json('last_page'))->toBe(2);

    $historique = $this->actingAs($user)->getJson('/api/caisse/cloture/sections/historique?caisse_id='.$caisse->id.'&date='.$date);

    $historique->assertSuccessful();

    expect($historique->json('data'))->toHaveCount(10)
        ->and($historique->json('per_page'))->toBe(10)
        ->and($historique->json('total'))->toBe(12);

    $this->actingAs($user)->getJson('/api/caisse/cloture/sections/inconnue')->assertNotFound();
});

it('persists the closure window and blocks entries outside it', function (): void {
    $user = clotureUtilisateurFeature();
    $agence = clotureAgenceFeature();
    $caisse = clotureCaisseFeature($agence);
    $caissier = clotureCaissierFeature($agence);
    $date = now()->toDateString();

    $entree = [
        'date_operation' => $date.' 11:00:00',
        'caisse_id' => $caisse->id,
        'caissier_id' => $caissier->id,
        'montant' => 5000,
        'description' => 'Encaissement test fenêtre',
    ];

    $ouverture = $this->actingAs($user)->postJson('/cloture-journaliere/ouvrir', [
        'date' => $date,
        'caisse_id' => $caisse->id,
    ]);

    $ouverture->assertSuccessful();

    expect($ouverture->json('fenetre.ouverte'))->toBeTrue()
        ->and($ouverture->json('fenetre.statut'))->toBe('ouverte')
        ->and($ouverture->json('fenetre.fenetre_id'))->not->toBeNull();

    $this->actingAs($user)->postJson('/mouvements-caisse/encaissement', $entree)->assertSuccessful();

    $fermeture = $this->actingAs($user)->postJson('/cloture-journaliere/fermer', [
        'date' => $date,
        'caisse_id' => $caisse->id,
    ]);

    $fermeture->assertSuccessful();

    expect($fermeture->json('fenetre.ouverte'))->toBeFalse()
        ->and($fermeture->json('fenetre.fermee'))->toBeTrue()
        ->and($fermeture->json('fenetre.statut'))->toBe('fermee');

    $bloque = $this->actingAs($user)->postJson('/mouvements-caisse/encaissement', $entree);

    $bloque->assertStatus(423);

    expect($bloque->json('error'))->toBe('Fenêtre de clôture fermée');

    $contexte = $this->actingAs($user)->getJson('/api/caisse/contexte?caisse_id='.$caisse->id);

    $contexte->assertSuccessful();

    expect($contexte->json('cloture.fermee'))->toBeTrue()
        ->and($contexte->json('cloture.statut'))->toBe('fermee');

    $this->actingAs($user)->postJson('/cloture-journaliere/ouvrir', [
        'date' => $date,
        'caisse_id' => $caisse->id,
    ])->assertSuccessful();

    $this->actingAs($user)->postJson('/mouvements-caisse/encaissement', $entree)->assertSuccessful();
});

it('reuses the opened window when validating and locks the day afterwards', function (): void {
    $user = clotureUtilisateurFeature();
    $agence = clotureAgenceFeature();
    $caisse = clotureCaisseFeature($agence);
    $caissier = clotureCaissierFeature($agence);
    $date = now()->toDateString();

    $this->actingAs($user)->postJson('/cloture-journaliere/ouvrir', [
        'date' => $date,
        'caisse_id' => $caisse->id,
    ])->assertSuccessful();

    $validation = $this->actingAs($user)->postJson('/cloture-journaliere/valider', [
        'date' => $date,
        'caisse_id' => $caisse->id,
        'commentaire' => 'Journée contrôlée',
        'ecarts' => [],
    ]);

    $validation->assertSuccessful();

    $cloture = ClotureJournaliere::query()
        ->whereDate('date_cloture', $date)
        ->where('caisse_id', $caisse->id)
        ->where('statut', 'validee')
        ->first();

    expect($cloture)->not->toBeNull()
        ->and((int) $cloture->ouvert_par)->toBe($user->id)
        ->and($cloture->fermee_le)->not->toBeNull();

    expect(ClotureJournaliere::query()
        ->whereDate('date_cloture', $date)
        ->where('caisse_id', $caisse->id)
        ->count())->toBe(1);

    $statut = $this->actingAs($user)->getJson('/cloture-journee/statut?date='.$date.'&caisse_id='.$caisse->id);

    $statut->assertSuccessful();

    expect($statut->json('cloturee'))->toBeTrue()
        ->and($statut->json('ouverte'))->toBeFalse()
        ->and($statut->json('statut'))->toBe('validee');

    $this->actingAs($user)->postJson('/mouvements-caisse/encaissement', [
        'date_operation' => $date.' 12:00:00',
        'caisse_id' => $caisse->id,
        'caissier_id' => $caissier->id,
        'montant' => 2000,
        'description' => 'Encaissement après clôture',
    ])->assertStatus(423);
});
