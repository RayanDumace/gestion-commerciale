<?php

use App\Models\Agence;
use App\Models\Article;
use App\Models\StockParEntrepot;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function creerAgenceArticlesParVille(): Agence
{
    return Agence::query()->create([
        'identifiant' => 'AG-ART-VILLE',
        'libelle' => 'AGENCE ARTICLES VILLE',
        'ville' => 'Douala',
        'localisation' => 'Douala',
        'depot' => 'DEP-ART-VILLE',
        'tel_1' => '600000177',
        'responsable' => 'Responsable test',
        'type_agence' => 'agence',
        'statut' => 'active',
    ]);
}

it('pagine les articles dune ville au lieu de charger toute la liste', function (): void {
    $agence = creerAgenceArticlesParVille();

    foreach (range(1, 3) as $index) {
        $article = Article::query()->create([
            'code' => 'ART-VILLE-'.$index,
            'nom' => 'Article ville '.$index,
            'actif' => true,
        ]);

        StockParEntrepot::query()->create(array_merge(
            StockParEntrepot::identityAttributes($article->id, $agence->id),
            ['stock_actuel' => 10],
        ));
    }

    $this->getJson('/articles-par-ville/Douala?per_page=2')
        ->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('per_page', 2)
        ->assertJsonPath('total', 3)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(2, 'data');

    $this->getJson('/articles-par-ville/Douala?per_page=2&page=2')
        ->assertOk()
        ->assertJsonPath('current_page', 2)
        ->assertJsonCount(1, 'data');
});
