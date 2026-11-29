<?php

use App\Models\Agence;
use App\Models\Client;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerContexteCreances(): array
{
    $user = User::factory()->create([
        'authenticatable_type' => null,
        'authenticatable_id' => null,
    ]);

    $agence = Agence::query()->create([
        'identifiant' => 'AG-PAG',
        'libelle' => 'AGENCE PAGINATION',
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-PAG',
        'tel_1' => '600000000',
        'responsable' => 'Responsable',
        'statut' => 'active',
    ]);

    $client = Client::query()->create([
        'code' => 'CLI-PAG',
        'nom' => 'Client Pagination',
        'type' => 'societe',
        'categorie' => 'taxable',
        'delai_echeance' => 30,
    ]);

    return [$user, $agence, $client];
}

function creerFactureCreance(Client $client, Agence $agence, int $index): Facture
{
    return Facture::query()->create([
        'code_facture' => 'FAC-PAG-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
        'client_id' => $client->id,
        'agence_id' => $agence->id,
        'total_ttc' => 100000,
        'montant_ttc' => 100000,
        'acompte' => 0,
        'date_facture' => now()->subDays(40)->toDateString(),
        // Index 1-5 : en retard, index 6 : aujourd'hui, index 7-12 : à venir sous 7 jours.
        'date_echeance' => now()->addDays($index - 6)->toDateString(),
        'statut' => 'validee',
    ]);
}

it('pagine les créances par dix avec des statistiques globales', function (): void {
    [$user, $agence, $client] = creerContexteCreances();

    foreach (range(1, 12) as $index) {
        creerFactureCreance($client, $agence, $index);
    }

    $premierePage = $this->actingAs($user)->getJson('/api/factures/creances/liste?per_page=10&page=1');

    $premierePage->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('pagination.current_page', 1)
        ->assertJsonPath('pagination.last_page', 2)
        ->assertJsonPath('pagination.per_page', 10)
        ->assertJsonPath('pagination.total', 12)
        ->assertJsonPath('pagination.from', 1)
        ->assertJsonPath('pagination.to', 10)
        ->assertJsonPath('statistiques.nombre_echeances', 12)
        ->assertJsonPath('statistiques.nombre_en_retard', 5)
        ->assertJsonPath('statistiques.nombre_a_venir_7j', 7);

    expect((float) $premierePage->json('statistiques.total_echeances'))->toEqual(1200000.0);

    $deuxiemePage = $this->actingAs($user)->getJson('/api/factures/creances/liste?per_page=10&page=2');

    $deuxiemePage->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('pagination.current_page', 2)
        ->assertJsonPath('pagination.from', 11)
        ->assertJsonPath('pagination.to', 12)
        ->assertJsonPath('statistiques.nombre_echeances', 12);
});

it('pagine les créances en recouvrement avec des statistiques globales', function (): void {
    [$user, $agence, $client] = creerContexteCreances();

    // 12 factures toutes en retard (échéance dépassée) et non soldées.
    foreach (range(1, 12) as $index) {
        Facture::query()->create([
            'code_facture' => 'FAC-REC-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'client_id' => $client->id,
            'agence_id' => $agence->id,
            'total_ttc' => 50000,
            'montant_ttc' => 50000,
            'acompte' => 0,
            'date_facture' => now()->subDays(60)->toDateString(),
            'date_echeance' => now()->subDays($index + 5)->toDateString(),
            'statut' => 'validee',
        ]);
    }

    $reponse = $this->actingAs($user)->getJson('/api/factures/creances/recouvrement?per_page=10&page=1');

    $reponse->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('pagination.total', 12)
        ->assertJsonPath('pagination.last_page', 2)
        ->assertJsonPath('statistiques.total_recouvrement', 12);

    expect((float) $reponse->json('statistiques.montant_total'))->toEqual(600000.0);
});

it('pagine les créances soldées', function (): void {
    [$user, $agence, $client] = creerContexteCreances();

    // 12 factures entièrement réglées via acompte (reste à payer = 0).
    foreach (range(1, 12) as $index) {
        Facture::query()->create([
            'code_facture' => 'FAC-SOL-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'client_id' => $client->id,
            'agence_id' => $agence->id,
            'total_ttc' => 75000,
            'montant_ttc' => 75000,
            'acompte' => 75000,
            'date_facture' => now()->subDays(30)->toDateString(),
            'date_echeance' => now()->subDays(10)->toDateString(),
            'statut' => 'validee',
        ]);
    }

    $reponse = $this->actingAs($user)->getJson('/api/factures/creances/soldees?per_page=10&page=1');

    $reponse->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('pagination.total', 12)
        ->assertJsonPath('pagination.last_page', 2)
        ->assertJsonPath('statistiques.total_creances_soldees', 12);

    expect((float) $reponse->json('statistiques.montant_total'))->toEqual(900000.0);
});

it('borne la taille de page des créances à cinquante éléments', function (): void {
    [$user, $agence, $client] = creerContexteCreances();

    foreach (range(1, 3) as $index) {
        creerFactureCreance($client, $agence, $index);
    }

    $this->actingAs($user)
        ->getJson('/api/factures/creances/liste?per_page=999&page=1')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('pagination.per_page', 50)
        ->assertJsonPath('pagination.total', 3);
});
