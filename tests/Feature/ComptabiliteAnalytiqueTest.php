<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('gère axes sections ventilations et report à nouveau analytique', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $axe = $this->postJson('/comptabilite/dimensions/analytique/axes', [
        'code' => 'AXE01', 'libelle' => 'Centres de coûts', 'type_axe' => 'centre_cout', 'plan_code' => 'P1', 'structure_niveaux' => '2,2', 'longueur_code' => 4, 'obligatoire' => false, 'report_a_nouveau' => true,
    ])->assertCreated()->json('data');

    $section = $this->postJson('/comptabilite/dimensions/analytique/sections', [
        'axe_uuid' => $axe['uuid'], 'code' => 'CC01', 'libelle' => 'Production', 'niveau' => 1, 'type_section' => 'principale', 'sens' => 'debit', 'report_a_nouveau' => true, 'solde_ouverture' => 50000, 'accepte_saisie' => true,
    ])->assertCreated()->json('data');

    $this->postJson('/comptabilite/dimensions/analytique/ventilations', [
        'code' => 'VENT1', 'libelle' => 'Répartition production', 'axe_uuid' => $axe['uuid'], 'type_repartition' => 'pourcentage',
        'lignes' => [['section_analytique_uuid' => $section['uuid'], 'pourcentage' => 100]],
    ])->assertCreated();

    $this->postJson('/comptabilite/dimensions/analytique/report-a-nouveau', ['axe_uuid' => $axe['uuid'], 'date' => '2026-01-01'])->assertOk()->assertJsonPath('data.created', 1);

    $this->getJson('/comptabilite/dimensions/analytique/balance?axe_uuid='.$axe['uuid'])->assertOk()->assertJsonPath('success', true);

    expect(DB::table('lignes_ecritures_analytiques')->where('section_analytique_uuid', $section['uuid'])->count())->toBe(1);
});
