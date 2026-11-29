<?php

use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\LigneEntreeStock;

it('affiche uniquement le total en pièces lorsque la saisie est faite en pièce', function () {
    $ligne = new LigneEntreeStock([
        'quantite' => 48,
        'unite' => 'CTN-12',
        'type_saisie' => 'piece',
        'multiplicateur' => 1,
        'conditionnement' => 'CTN-12',
    ]);

    expect($ligne->type_saisie_effectif)->toBe('piece')
        ->and($ligne->quantite_saisie)->toBe(48.0)
        ->and($ligne->quantite_affichee)->toBe('48 pièces');
});

it('affiche le libellé configuré après le multiplicateur et le total', function () {
    $article = new Article;
    $article->setRelation('categorie', new CategorieArticle([
        'conditionnement' => 'CTN-24',
    ]));
    $ligne = new LigneEntreeStock([
        'quantite' => 48,
        'unite' => 'Bouteille',
        'type_saisie' => 'pack',
        'multiplicateur' => 24,
        'conditionnement' => 'Bouteille',
    ]);
    $ligne->setRelation('article', $article);

    expect($ligne->type_saisie_effectif)->toBe('pack')
        ->and($ligne->quantite_saisie)->toBe(2.0)
        ->and($ligne->quantite_affichee)->toBe('2 CTN-24 × 24 Bouteille — total : 48 Bouteille');
});

it('accorde les libellés simples de conditionnement au pluriel', function () {
    $ligne = new LigneEntreeStock([
        'quantite' => 24,
        'unite' => 'Carton',
        'type_saisie' => 'pack',
        'multiplicateur' => 12,
        'conditionnement' => 'Carton',
    ]);

    expect($ligne->quantite_affichee)->toBe('2 Cartons × 12 Carton — total : 24 Carton');
});

it('interprète les anciens conditionnements sans modifier les nouvelles saisies en pièce', function () {
    $ligneHistorique = new LigneEntreeStock([
        'quantite' => 48,
        'unite' => 'CTN-12',
    ]);

    expect($ligneHistorique->type_saisie_effectif)->toBe('pack')
        ->and($ligneHistorique->multiplicateur_effectif)->toBe(12.0)
        ->and($ligneHistorique->quantite_affichee)->toBe('4 CTN-12 × 12 CTN-12 — total : 48 CTN-12');
});

it("affiche le conditionnement actuel de l'article avant l'ancien libellé de la ligne", function () {
    $article = new Article([
        'conditionnement' => 'PALETTE/24',
    ]);
    $ligne = new LigneEntreeStock([
        'quantite' => 240,
        'type_saisie' => 'pack',
        'multiplicateur' => 24,
        'conditionnement' => 'Palette',
    ]);
    $ligne->setRelation('article', $article);

    expect($ligne->quantite_affichee)->toBe('10 PALETTE/24 × 24 Palette — total : 240 Palette');
});
