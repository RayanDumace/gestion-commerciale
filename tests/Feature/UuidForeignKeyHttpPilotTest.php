<?php

use App\Models\User;
use App\Models\Ville;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('accepts ville_uuid when creating a client', function (): void {
    $user = User::factory()->create();
    $ville = Ville::query()->create([
        'nom' => 'Douala',
        'code' => 'DLA',
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/clients', [
            'code' => 'CLIUUID1',
            'nom' => 'Client UUID',
            'type' => 'societe',
            'adresse' => 'Rue 1',
            'categorie' => 'taxable',
            'telephone' => '677000111',
            'nui' => 'NUI001',
            'ville_uuid' => $ville->uuid,
        ]);

    $response->assertSuccessful();
    $this->assertDatabaseHas('clients', [
        'code' => 'CLIUUID1',
        'ville_id' => $ville->id,
        'ville_uuid' => $ville->uuid,
    ]);
});

it('accepts ville_uuid when updating a client', function (): void {
    $user = User::factory()->create();
    $ville1 = Ville::query()->create(['nom' => 'Yaoundé', 'code' => 'YDE']);
    $ville2 = Ville::query()->create(['nom' => 'Douala', 'code' => 'DLA']);

    $client = \App\Models\Client::factory()->create([
        'code' => 'CLIUUID2',
        'nom' => 'Client',
        'type' => 'societe',
        'adresse' => 'Rue',
        'telephone' => '677000222',
        'categorie' => 'taxable',
        'ville_id' => $ville1->id,
    ]);

    $response = $this
        ->actingAs($user)
        ->putJson("/clients/{$client->id}", [
            'nom' => 'Client Modif',
            'type' => 'societe',
            'adresse' => 'Rue 2',
            'telephone' => '677000222',
            'categorie' => 'taxable',
            'ville_uuid' => $ville2->uuid,
            'nui' => 'NUI123',
        ]);

    $response->assertSuccessful();
    $this->assertDatabaseHas('clients', [
        'id' => $client->id,
        'ville_id' => $ville2->id,
        'ville_uuid' => $ville2->uuid,
    ]);
});
