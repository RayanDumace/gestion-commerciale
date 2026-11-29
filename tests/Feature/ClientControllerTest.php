<?php

use App\Models\Client;
use App\Models\User;
use App\Models\Ville;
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
            'nui' => 'NUI-CLI001',
            // ville manquante
        ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['ville_id']);
});

it('enregistre la ville lors de la création dun client', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'code' => 'VILLE-CLI002',
        'nom' => 'Douala',
        'pays' => 'Cameroun',
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => 'CLI002',
            'nom' => 'Client Ville',
            'type' => 'societe',
            'adresse' => '456 Avenue Centrale',
            'categorie' => 'taxable',
            'ville_uuid' => $ville->uuid,
            'telephone' => '677000222',
            'nui' => 'NUI-CLI002',
        ]);

    $response->assertSuccessful();

    $this->assertDatabaseHas('clients', [
        'code' => 'CLI002',
        'ville_uuid' => $ville->uuid,
    ]);
});

it('exige la ville lors de la mise à jour dun client', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'code' => 'VILLE-CLI100',
        'nom' => 'Yaoundé',
        'pays' => 'Cameroun',
    ]);
    $client = Client::factory()->create([
        'code' => 'CLI100',
        'nom' => 'Client Initial',
        'type' => 'societe',
        'telephone' => '677000333',
        'ville_uuid' => $ville->uuid,
        'categorie' => 'taxable',
    ]);

    $response = $this
        ->actingAs($user)
        ->putJson("/clients/{$client->id}", [
            'nom' => 'Client Initial',
            'type' => 'societe',
            'adresse' => '789 Boulevard',
            'telephone' => '677000333',
            'nui' => 'NUI-CLI100',
            'categorie' => 'taxable',
            'ville_uuid' => '',
        ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['ville_id']);
});

it('accepte un client sans categorie', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'code' => 'VILLE-CLI200',
        'nom' => 'Douala',
        'pays' => 'Cameroun',
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => 'CLI200',
            'nom' => 'Client Sans Categorie',
            'type' => 'societe',
            'adresse' => 'Rue 123',
            'ville_uuid' => $ville->uuid,
            'telephone' => '677000999',
            'nui' => 'NUI-CLI200',
        ]);

    $response->assertSuccessful();

    $this->assertDatabaseHas('clients', [
        'code' => 'CLI200',
        'categorie' => null,
    ]);
});
