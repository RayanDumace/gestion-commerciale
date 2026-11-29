<?php

use App\Models\EcritureComptable;
use App\Models\LigneEcriture;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('grand livre returns json without a compte filter', function (): void {
    $response = $this->getJson('/ecritures-comptables/grand-livre');

    $response->assertSuccessful()
        ->assertJsonStructure(['lignes', 'soldes'])
        ->assertJson([
            'lignes' => [],
            'soldes' => [],
        ])->assertHeader('Content-Type', 'application/json');
});

test('grand livre filters by compte and returns account balances', function (): void {
    $ecriture = EcritureComptable::create([
        'numero' => 'EC-TEST-1',
        'date_ecriture' => '2026-01-15',
        'libelle' => 'Écriture test',
        'montant' => 150,
        'statut' => 'validée',
    ]);

    LigneEcriture::create([
        'ecriture_id' => $ecriture->id,
        'ecriture_uuid' => $ecriture->uuid,
        'compte' => '411',
        'libelle' => 'Client',
        'debit' => 150,
        'credit' => 0,
    ]);

    LigneEcriture::create([
        'ecriture_id' => $ecriture->id,
        'ecriture_uuid' => $ecriture->uuid,
        'compte' => '701',
        'libelle' => 'Vente',
        'debit' => 0,
        'credit' => 150,
    ]);

    $this->getJson('/ecritures-comptables/grand-livre?compte=411')
        ->assertSuccessful()
        ->assertJsonCount(1, 'lignes')
        ->assertJsonPath('lignes.0.compte', '411')
        ->assertJsonPath('soldes.411', 150)
        ->assertJsonMissingPath('soldes.701');
});
