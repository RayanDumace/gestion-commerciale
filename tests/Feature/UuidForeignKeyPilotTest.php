<?php

use App\Models\Article;
use App\Models\Client;
use App\Models\Facture;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('resolves uuid foreign keys from ids and vice versa', function (): void {
    $client = Client::factory()->create();

    $fromId = UuidForeignKeyResolver::resolve([
        'client_id' => $client->id,
    ], ['client' => 'clients']);

    expect($fromId['client_uuid'])->toBe($client->uuid);

    $fromUuid = UuidForeignKeyResolver::resolve([
        'client_uuid' => $client->uuid,
    ], ['client' => 'clients']);

    expect($fromUuid['client_id'])->toBe($client->id);
});

it('dual-writes pilot uuid foreign keys on save', function (): void {
    $client = Client::factory()->create();

    $facture = Facture::query()->create([
        'client_id' => $client->id,
        'client_detail' => 'Test',
        'date_facture' => now(),
        'statut' => 'en_attente',
        'total_ht' => 0,
        'montant_ht' => 0,
        'montant_tva' => 0,
        'montant_precompte' => 0,
        'montant_ttc' => 0,
        'total_ttc' => 0,
    ]);

    $facture->refresh();

    expect($facture->client_uuid)->toBe($client->uuid);
});

it('resolves article uuid foreign key rows', function (): void {
    $article = Article::query()->create([
        'code' => 'ART-TEST-001',
        'nom' => 'Article test',
    ]);

    $resolved = UuidForeignKeyResolver::resolveRow([
        'article_uuid' => $article->uuid,
        'nom' => 'Test',
    ], ['article' => 'articles']);

    expect($resolved['article_id'])->toBe($article->id);
});
