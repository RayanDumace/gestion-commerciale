<?php

use App\Http\Controllers\MouvementCaisseController;
use App\Models\Agence;
use App\Models\Caisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

it('calcule les soldes uniquement pour la caisse selectionnee', function (): void {
    $user = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);

    $this->actingAs($user);

    $agenceA = Agence::query()->create([
        'identifiant' => 'AG-A',
        'libelle' => 'AGENCE DOUALA',
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-A',
        'tel_1' => '600000001',
        'responsable' => 'Resp A',
    ]);

    $agenceB = Agence::query()->create([
        'identifiant' => 'AG-B',
        'libelle' => 'AGENCE YAOUNDE',
        'ville' => 'Yaoundé',
        'localisation' => 'Yaoundé',
        'depot' => 'DEP-B',
        'tel_1' => '600000002',
        'responsable' => 'Resp B',
    ]);

    $caisseDouala = Caisse::query()->create([
        'agence_id' => $agenceA->id,
        'nom_caisse' => 'CAISSE GENERALE DOUALA',
        'solde_initial' => 3750,
        'solde_actuel' => 3750,
        'statut' => 'active',
    ]);

    Caisse::query()->create([
        'agence_id' => $agenceB->id,
        'nom_caisse' => 'CAISSE YAOUNDE',
        'solde_initial' => 1361797,
        'solde_actuel' => 1361797,
        'statut' => 'active',
    ]);

    $date = now()->format('Y-m-d');

    $controller = app(MouvementCaisseController::class);
    $response = $controller->statistiquesJournee(new Request([
        'date' => $date,
        'caisse_id' => $caisseDouala->id,
    ]));

    $data = json_decode($response->getContent(), true);

    expect($data['solde_initial_journee_brut'])->toEqual(3750)
        ->and($data['solde_fin_journee_brut'])->toEqual(3750)
        ->and($data['encaissements_brut'])->toBe(0)
        ->and($data['decaissements_brut'])->toBe(0);
});
