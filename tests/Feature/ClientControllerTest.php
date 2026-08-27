<?php

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exige la ville lors de la création dun client', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => 'CLI001',
            'nom' => 'Client Test',
            'type' => 'societe',
            'adresse' => '123 Rue Principale',
            'categorie' => 'taxable',
            'telephone' => '677000111',
            // ville manquante
        ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['ville']);
});

it('enregistre la ville lors de la création dun client', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => 'CLI002',
            'nom' => 'Client Ville',
            'type' => 'societe',
            'adresse' => '456 Avenue Centrale',
            'categorie' => 'taxable',
            'ville' => 'Douala',
            'telephone' => '677000222',
        ]);

    $response->assertSuccessful();

    $this->assertDatabaseHas('clients', [
        'code' => 'CLI002',
        'ville' => 'Douala',
    ]);
});

it('exige la ville lors de la mise à jour dun client', function (): void {
    $user = User::factory()->create();
    $client = Client::factory()->create([
        'code' => 'CLI100',
        'nom' => 'Client Initial',
        'type' => 'societe',
        'telephone' => '677000333',
        'ville' => 'Yaoundé',
        'categorie' => 'taxable',
    ]);

    $response = $this
        ->actingAs($user)
        ->putJson("/clients/{$client->id}", [
            'nom' => 'Client Initial',
            'type' => 'societe',
            'adresse' => '789 Boulevard',
            'telephone' => '677000333',
            'categorie' => 'taxable',
            'ville' => '',
        ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['ville']);
});

it('exige la categorie lors de la création dun client', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => 'CLI200',
            'nom' => 'Client Sans Categorie',
            'type' => 'societe',
            'adresse' => 'Rue 123',
            'ville' => 'Douala',
            'telephone' => '677000999',
        ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['categorie']);
});

