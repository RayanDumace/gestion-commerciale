<?php

use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\LigneEntreeStock;
use App\Services\ConditionnementResolver;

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

    expect($ligne->quantite_affichee)->toBe('2 Cartons × 12 pièces — total : 24 pièces');
});

it('interprète les anciens conditionnements sans modifier les nouvelles saisies en pièce', function () {
    $ligneHistorique = new LigneEntreeStock([
        'quantite' => 48,
        'unite' => 'CTN-12',
    ]);

    expect($ligneHistorique->type_saisie_effectif)->toBe('pack')
        ->and($ligneHistorique->multiplicateur_effectif)->toBe(12.0)
        ->and($ligneHistorique->quantite_affichee)->toBe('4 CTN-12 × 12 pièces — total : 48 pièces');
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

    expect($ligne->quantite_affichee)->toBe('10 PALETTE/24 × 24 pièces — total : 240 pièces');
});

it('affiche le vrai sous-conditionnement comme unité de base', function () {
    $resolver = new class extends ConditionnementResolver
    {
        public function forArticle(?Article $article): array
        {
            return [
                'conditionnement' => 'Palettes',
                'libelle' => 'Btlles',
                'multiplicateur' => 24.0,
                'sous_conditionnement' => [
                    'conditionnement' => 'bouteilles',
                    'libelle' => 'Btlles',
                    'multiplicateur' => 1.0,
                ],
            ];
        }
    };
    app()->instance(ConditionnementResolver::class, $resolver);

    $article = new Article;
    $article->setRelation('categorie', new CategorieArticle([
        'conditionnement' => 'Palettes',
    ]));

    $ligne = new LigneEntreeStock([
        'quantite' => 1200,
        'unite' => 'Palettes',
        'type_saisie' => 'pack',
        'multiplicateur' => 24,
        'conditionnement' => 'Palettes',
    ]);
    $ligne->setRelation('article', $article);

    expect($ligne->quantite_affichee)->toBe('50 Palettes × 24 Btlles — total : 1 200 Btlles');
});

it('expose la quantité et le prix tels que saisis pour les exports', function () {
    $resolver = new class extends ConditionnementResolver
    {
        public function forArticle(?Article $article): array
        {
            return [
                'conditionnement' => 'Palettes',
                'libelle' => 'Btlles',
                'multiplicateur' => 24.0,
                'sous_conditionnement' => [
                    'conditionnement' => 'bouteilles',
                    'libelle' => 'Btlles',
                    'multiplicateur' => 1.0,
                ],
            ];
        }
    };
    app()->instance(ConditionnementResolver::class, $resolver);

    $article = new Article;
    $article->setRelation('categorie', new CategorieArticle([
        'conditionnement' => 'Palettes',
    ]));

    $ligne = new LigneEntreeStock([
        'quantite' => 1200,
        'unite' => 'Btlles',
        'type_saisie' => 'pack',
        'multiplicateur' => 24,
        'conditionnement' => 'Palettes',
        'prix_achat' => 625,
    ]);
    $ligne->setRelation('article', $article);

    expect($ligne->quantite_saisie_affichee)->toBe('50 Palettes')
        ->and($ligne->unite_saisie)->toBe('Palettes')
        ->and($ligne->prix_unitaire_saisi)->toBe(15000.0);
});
