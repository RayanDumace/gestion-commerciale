<?php

use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('persists per article custom price category labels', function (): void {
    $user = User::factory()->create();

    $categorie = CategorieArticle::query()->create([
        'code' => 'CAT-PRIX',
        'libelle' => 'Catégorie prix',
        'type_element' => 'marchandise',
        'conditionnement' => 'piece',
        'compte_comptable' => '601100',
    ]);

    $labels = [
        'prix_achat' => 'Prix achat revu',
        'prix_grossiste' => 'Grossiste pro',
        'prix_detailant' => 'Détaillant standard',
        'prix_relationnel' => 'Tarif partenaire',
        'prix_passager' => 'Tarif occasionnel',
        'prix_supermarche' => 'Supermarché grande surface',
        'prix_caviste' => 'Caviste sélection',
        'charges_achat' => 'Charges internes',
        'cout_achat' => 'Coût rendu',
    ];

    $this->actingAs($user)->postJson('/articles', [
        'code' => 'ART-PRIX-001',
        'nom' => 'Article prix personnalisés',
        'categorie_id' => $categorie->id,
        'description' => null,
        'unite' => 'piece',
        'conditionnement' => 'piece',
        'type' => 'marchandise',
        'stock_min' => 0,
        'stock_max' => 0,
        'prix_achat' => 1000,
        'charges_achat' => 150,
        'prix_grossiste' => 1200,
        'prix_detailant' => 1300,
        'prix_relationnel' => 1250,
        'prix_passager' => 1400,
        'prix_supermarche' => 1180,
        'prix_caviste' => 1220,
        'prix_libelles' => $labels,
        'actif' => true,
    ])->assertCreated();

    $article = Article::query()->where('code', 'ART-PRIX-001')->firstOrFail();

    expect($article->prix_libelles)->toMatchArray($labels)
        ->and((float) $article->charges_achat)->toBe(150.0);
});
