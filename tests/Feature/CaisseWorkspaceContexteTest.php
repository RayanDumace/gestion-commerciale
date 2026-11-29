<?php

use App\Models\Agence;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\MouvementCaisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function caisseWorkspaceAgence(): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-CAI',
        'libelle' => 'AGENCE CAISSE TEST',
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-CAI',
        'tel_1' => '600000099',
        'responsable' => 'Responsable test',
        'statut' => 'active',
    ]);
}

it('exposes the unified caisse context for an authenticated supervisor', function (): void {
    $user = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
    $agence = caisseWorkspaceAgence();

    $caisse = Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'CAISSE PRINCIPALE TEST',
        'type' => 'principale',
        'solde_initial' => 125000,
        'solde_actuel' => 125000,
        'statut' => 'active',
    ]);

    $reponse = $this->actingAs($user)->getJson('/api/caisse/contexte');

    $reponse->assertSuccessful()->assertJsonStructure([
        'agences',
        'caisses',
        'caissiers',
        'selection' => ['agence_id', 'caisse_id', 'caissier_id'],
        'cloture' => ['ouverte', 'cloturee', 'date', 'derniere_cloture'],
        'stats_jour' => ['encaissements_brut', 'decaissements_brut', 'nombre_mouvements'],
        'capacites' => ['superviser', 'voir_stats_globales', 'est_caissier'],
        'nombre_en_attente',
        'genere_le',
    ]);

    expect($reponse->json('agences.0.libelle'))->toBe('AGENCE CAISSE TEST')
        ->and($reponse->json('caisses.0.nom'))->toBe('CAISSE PRINCIPALE TEST')
        ->and((float) $reponse->json('caisses.0.solde_final'))->toBe(125000.0)
        ->and($reponse->json('selection.agence_id'))->toBe($agence->id)
        ->and($reponse->json('selection.caisse_id'))->toBe($caisse->id)
        ->and($reponse->json('capacites.superviser'))->toBeTrue()
        ->and($reponse->json('nombre_en_attente'))->toBe(0);
});

it('paginates caisse movements by ten and filters them by amount range', function (): void {
    $user = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
    $agence = caisseWorkspaceAgence();

    $caisse = Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'CAISSE PAGINEE TEST',
        'type' => 'principale',
        'solde_initial' => 0,
        'solde_actuel' => 0,
        'statut' => 'active',
    ]);

    $caissier = Caissier::query()->create([
        'agence_id' => $agence->id,
        'nom' => 'Caissier',
        'prenom' => 'Pagination',
        'matricule' => 'CAIS-PAG-TEST',
        'telephone' => '600000098',
        'date_affectation' => now()->toDateString(),
    ]);

    foreach (range(1, 12) as $index) {
        MouvementCaisse::query()->create([
            'caisse_id' => $caisse->id,
            'caissier_id' => $caissier->id,
            'type_mouvement' => 'encaissement',
            'montant' => $index * 1000,
            'description' => 'Mouvement paginé '.$index,
            'date_operation' => now()->subDays(12 - $index),
            'statut' => 'en_attente',
            'document' => 'DOC-PAG-'.$index,
        ]);
    }

    $reponse = $this->actingAs($user)->getJson('/api/caisse/mouvements?caisse_id='.$caisse->id);

    $reponse->assertSuccessful()->assertJsonStructure([
        'data',
        'current_page',
        'last_page',
        'per_page',
        'total',
        'from',
        'to',
    ]);

    expect($reponse->json('data'))
        ->toHaveCount(10)
        ->and($reponse->json('per_page'))->toBe(10)
        ->and($reponse->json('total'))->toBe(12)
        ->and($reponse->json('last_page'))->toBe(2)
        ->and($reponse->json('current_page'))->toBe(1);

    $filtree = $this->actingAs($user)->getJson('/api/caisse/mouvements?caisse_id='.$caisse->id.'&montant_min=5000&montant_max=7000');

    $filtree->assertSuccessful();

    expect($filtree->json('data'))->toHaveCount(3)
        ->and($filtree->json('total'))->toBe(3)
        ->and(collect($filtree->json('data'))->pluck('montant_brut')->map(fn ($montant) => (float) $montant)->sort()->values()->all())
        ->toBe([5000.0, 6000.0, 7000.0]);

    $deuxiemePage = $this->actingAs($user)->getJson('/api/caisse/mouvements?caisse_id='.$caisse->id.'&page=2');

    $deuxiemePage->assertSuccessful();

    expect($deuxiemePage->json('data'))->toHaveCount(2)
        ->and($deuxiemePage->json('current_page'))->toBe(2);

    $contexte = $this->actingAs($user)->getJson('/api/caisse/contexte?caisse_id='.$caisse->id);

    $contexte->assertSuccessful();

    expect($contexte->json('nombre_en_attente'))->toBe(12);
});

it('excludes inactive caisses from the unified context', function (): void {
    $user = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);
    $agence = caisseWorkspaceAgence();

    Caisse::query()->create([
        'agence_id' => $agence->id,
        'nom_caisse' => 'CAISSE FERMEE TEST',
        'solde_initial' => 0,
        'solde_actuel' => 0,
        'statut' => 'inactive',
    ]);

    $reponse = $this->actingAs($user)->getJson('/api/caisse/contexte');

    $reponse->assertSuccessful();

    expect($reponse->json('caisses'))->toBeEmpty()
        ->and($reponse->json('selection.caisse_id'))->toBeNull();
});

it('requires authentication to load the unified caisse context', function (): void {
    $this->getJson('/api/caisse/contexte')->assertUnauthorized();
});
