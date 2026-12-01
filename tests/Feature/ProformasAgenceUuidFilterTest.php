<?php

use App\Models\Agence;
use App\Models\Proforma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerAgenceProformaUuid(string $suffixe): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-PRO-UUID-'.$suffixe,
        'libelle' => 'AGENCE PROFORMA UUID '.$suffixe,
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-PRO-UUID-'.$suffixe,
        'tel_1' => '600000166',
        'responsable' => 'Responsable test',
        'type_agence' => 'agence',
        'statut' => 'active',
    ]);
}

function creerProformaAgenceUuid(Agence $agence, string $code): Proforma
{
    return Proforma::query()->create([
        'code_proforma' => $code,
        'agence_id' => $agence->id,
        'statut' => 'en_attente',
        'converti' => false,
        'total_ht' => 1000,
        'montant_ht' => 1000,
        'montant_ttc' => 1180,
        'total_ttc' => 1180,
        'date_proforma' => '2026-04-01',
    ]);
}

it('filtre les proformas quand seul un uuid dagence est fourni', function (): void {
    $agenceA = creerAgenceProformaUuid('A');
    $agenceB = creerAgenceProformaUuid('B');

    foreach (range(1, 2) as $index) {
        creerProformaAgenceUuid($agenceA, 'PRU-A'.$index);
    }
    creerProformaAgenceUuid($agenceB, 'PRU-B');

    $utilisateur = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);

    $reponse = $this->actingAs($utilisateur)->getJson('/api/proformas/consultation?per_page=1&agence_uuid='.$agenceA->uuid)
        ->assertOk()
        ->assertJsonPath('pagination.total', 2)
        ->assertJsonPath('pagination.last_page', 2)
        ->assertJsonCount(1, 'data');

    expect(collect($reponse->json('data'))->pluck('code_proforma'))->not->toContain('PRU-B');
});
