<?php

use App\Http\Controllers\EntreeStockController;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Services\ConditionnementResolver;

function normaliserUniteEntree(array $ligne, Article $article, ?ConditionnementResolver $resolver = null): array
{
    $method = new ReflectionMethod(EntreeStockController::class, 'normaliserUniteDeSaisie');
    $resolver ??= new class extends ConditionnementResolver
    {
        public function forArticle(?Article $article): array
        {
            $label = $article?->categorie?->conditionnement ?: $article?->conditionnement ?: 'Pack';
            preg_match('/(\d+(?:[.,]\d+)?)(?!.*\d)/', $label, $matches);

            return [
                'conditionnement' => $label,
                'libelle' => $label,
                'multiplicateur' => isset($matches[1]) ? (float) str_replace(',', '.', $matches[1]) : 1.0,
                'sous_conditionnement' => null,
            ];
        }
    };

    return $method->invoke(new EntreeStockController($resolver), $ligne, $article);
}

it('utilise Pièce comme unité pour une saisie en pièces', function () {
    $article = new Article([
        'conditionnement' => 'CARTON-6',
    ]);
    $article->setRelation('categorie', null);

    $ligne = normaliserUniteEntree([
        'type_saisie' => 'piece',
        'unite' => 'CARTON-6',
        'multiplicateur' => 6,
    ], $article);

    expect($ligne['unite'])->toBe('Pièce')
        ->and($ligne['conditionnement'])->toBe('Pièce')
        ->and($ligne['multiplicateur'])->toBe(1);
});

it('utilise le conditionnement de la catégorie comme conditionnement pour une saisie en packs', function () {
    $article = new Article([
        'conditionnement' => 'CARTON-6',
    ]);
    $article->setRelation('categorie', new CategorieArticle([
        'conditionnement' => 'PALETTE/24',
    ]));

    $ligne = normaliserUniteEntree([
        'type_saisie' => 'pack',
        'unite' => 'Pièce',
        'multiplicateur' => 999,
        'conditionnement' => 'Valeur envoyée par le navigateur',
    ], $article);

    expect($ligne['unite'])->toBe('Pièce')
        ->and($ligne['conditionnement'])->toBe('PALETTE/24')
        ->and($ligne['multiplicateur'])->toBe(24.0);
});

it("utilise le conditionnement de la catégorie lorsque l'article n'en définit pas", function () {
    $categorie = new CategorieArticle([
        'conditionnement' => 'CARTON-12',
    ]);
    $article = new Article;
    $article->setRelation('categorie', $categorie);

    $ligne = normaliserUniteEntree([
        'type_saisie' => 'pack',
    ], $article);

    expect($ligne['unite'])->toBe('Pièce')
        ->and($ligne['conditionnement'])->toBe('CARTON-12');
});

it('stocke la quantité en unité de base et garde le pack comme conditionnement', function () {
    $article = new Article([
        'conditionnement' => 'Palettes',
    ]);
    $article->setRelation('categorie', new CategorieArticle([
        'conditionnement' => 'Palettes',
    ]));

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

    $ligne = normaliserUniteEntree([
        'type_saisie' => 'pack',
        'quantite' => 1200,
        'multiplicateur' => 24,
    ], $article, $resolver);

    expect($ligne['unite'])->toBe('Btlles')
        ->and($ligne['conditionnement'])->toBe('Palettes')
        ->and($ligne['multiplicateur'])->toBe(24.0);
});

it('stocke le vrai sous-conditionnement comme unité de base pour une saisie pièce', function () {
    $article = new Article([
        'conditionnement' => 'Palettes',
    ]);
    $article->setRelation('categorie', new CategorieArticle([
        'conditionnement' => 'Palettes',
    ]));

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

    $ligne = normaliserUniteEntree([
        'type_saisie' => 'piece',
        'quantite' => 1000,
        'multiplicateur' => 1,
    ], $article, $resolver);

    expect($ligne['unite'])->toBe('Btlles')
        ->and($ligne['conditionnement'])->toBe('Btlles')
        ->and($ligne['multiplicateur'])->toBe(1);
});
