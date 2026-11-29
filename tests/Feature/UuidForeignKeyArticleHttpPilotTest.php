<?php

use App\Models\CategorieArticle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('accepts uuid foreign keys when creating an article', function (): void {
    $user = User::factory()->create();
    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-1',
        'libelle' => 'Catégorie test',
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson('/articles', [
            'code' => 'ART-UUID-1',
            'nom' => 'Article UUID',
            'categorie_uuid' => $categorie->uuid,
            'unite' => 'piece',
            'conditionnement' => 'Carton',
            'type' => 'marchandise',
            'actif' => true,
        ]);

    $response->assertSuccessful();
    $this->assertDatabaseHas('articles', [
        'code' => 'ART-UUID-1',
        'categorie_id' => $categorie->id,
        'categorie_uuid' => $categorie->uuid,
    ]);
});
