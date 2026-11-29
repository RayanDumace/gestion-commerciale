<?php

use App\Support\DocumentUnitFormatter;

it('masque les décimales des quantités entières et conserve les fractions', function () {
    expect(DocumentUnitFormatter::formaterNombre(1))->toBe('1')
        ->and(DocumentUnitFormatter::formaterNombre(1000))->toBe('1 000')
        ->and(DocumentUnitFormatter::formaterNombre(0))->toBe('0')
        ->and(DocumentUnitFormatter::formaterNombre(1.25))->toBe('1,25');
});

it('affiche Pièce lorsque le document est saisi en pièces', function () {
    $ligne = (object) [
        'type_unite' => 'piece',
        'unite' => 'CARTON-6',
        'conditionnement' => 'PALETTE/24',
    ];

    expect(DocumentUnitFormatter::unite($ligne))->toBe('Pièce')
        ->and(DocumentUnitFormatter::unitePourQuantite($ligne, 2))->toBe('Pièces')
        ->and(DocumentUnitFormatter::uniteDePrix($ligne))->toBe('pièce')
        ->and(DocumentUnitFormatter::multiplicateur($ligne))->toBe(1.0)
        ->and(DocumentUnitFormatter::multiplicateurConditionnement($ligne))->toBe(24.0);
});

it("affiche le conditionnement de l'article lorsque le document est saisi en packs", function () {
    $ligne = (object) [
        'prix_pour' => 'pack',
        'article' => (object) [
            'conditionnement' => 'PALETTE/24',
        ],
    ];

    expect(DocumentUnitFormatter::unite($ligne))->toBe('PALETTE/24')
        ->and(DocumentUnitFormatter::unitePourQuantite($ligne, 2))->toBe('PALETTE/24')
        ->and(DocumentUnitFormatter::uniteDePrix($ligne))->toBe('PALETTE/24')
        ->and(DocumentUnitFormatter::multiplicateur($ligne))->toBe(24.0)
        ->and(DocumentUnitFormatter::quantiteDeStock($ligne, 48))->toBe('2 PALETTE/24 × 24 PALETTE/24 — total : 48 PALETTE/24');
});

it("utilise le conditionnement de la catégorie lorsqu'il manque sur l'article", function () {
    $ligne = (object) [
        'type_saisie_retour' => 'pack',
        'article' => (object) [
            'categorie' => (object) [
                'conditionnement' => 'CARTON-12',
            ],
        ],
    ];

    expect(DocumentUnitFormatter::unite($ligne))->toBe('CARTON-12')
        ->and(DocumentUnitFormatter::multiplicateur($ligne))->toBe(12.0);
});

it('sépare le nom du conditionnement de son libellé configuré', function () {
    $ligne = (object) [
        'type_unite' => 'pack',
        'article' => (object) [
            'conditionnement' => 'PALETTE/24',
            'conditionnement_libelle' => 'Bouteilles',
            'conditionnement_multiplicateur' => 36,
        ],
    ];

    expect(DocumentUnitFormatter::unite($ligne))->toBe('PALETTE/24')
        ->and(DocumentUnitFormatter::libelle($ligne))->toBe('Bouteilles')
        ->and(DocumentUnitFormatter::multiplicateur($ligne))->toBe(36.0)
        ->and(DocumentUnitFormatter::conversion($ligne, 2))->toBe('× 36 Bouteilles — total : 72 Bouteilles')
        ->and(DocumentUnitFormatter::quantiteDeStock($ligne, 72))->toBe('2 PALETTE/24 × 36 Bouteilles — total : 72 Bouteilles');
});

it('ne remplace jamais un multiplicateur absent par 24', function () {
    $ligne = (object) [
        'type_unite' => 'pack',
        'conditionnement' => 'Carton',
    ];

    expect(DocumentUnitFormatter::unite($ligne))->toBe('Carton')
        ->and(DocumentUnitFormatter::multiplicateur($ligne))->toBe(1.0);
});

it('masque une conversion dont le libellé répète le conditionnement', function () {
    $ligne = (object) [
        'type_unite' => 'pack',
        'conditionnement' => 'CARTON-6',
        'conditionnement_libelle' => 'CARTON',
        'multiplicateur' => 6,
    ];

    expect(DocumentUnitFormatter::unite($ligne))->toBe('CARTON-6')
        ->and(DocumentUnitFormatter::conversion($ligne, 2))->toBe('');
});

it('décompose un stock en conditionnements complets, pièces restantes et total en pièces', function () {
    $article = (object) [
        'conditionnement' => 'CARTON-6',
        'conditionnement_libelle' => 'Pièce',
    ];

    expect(DocumentUnitFormatter::decompositionStock($article, 71))->toBe([
        'conditionnements' => 11,
        'pieces_restantes' => 5.0,
        'total_pieces' => 71.0,
        'conditionnement' => 'CARTON-6',
        'libelle_piece' => 'Pièce',
        'niveaux' => [
            [
                'conditionnement' => 'CARTON-6',
                'libelle' => 'Pièce',
                'multiplicateur' => 6.0,
                'quantite' => 11,
            ],
        ],
    ]);
});

it('utilise le multiplicateur configuré sur un article pour décomposer le stock', function () {
    $article = (object) [
        'conditionnement' => 'Pack',
        'conditionnement_libelle' => 'Bouteilles',
        'conditionnement_multiplicateur' => 24,
    ];

    expect(DocumentUnitFormatter::decompositionStock($article, 576))->toBe([
        'conditionnements' => 24,
        'pieces_restantes' => 0.0,
        'total_pieces' => 576.0,
        'conditionnement' => 'Pack',
        'libelle_piece' => 'Bouteilles',
        'niveaux' => [
            [
                'conditionnement' => 'Pack',
                'libelle' => 'Bouteilles',
                'multiplicateur' => 24.0,
                'quantite' => 24,
            ],
        ],
    ])->and(DocumentUnitFormatter::decompositionStock($article, 3684))->toBe([
        'conditionnements' => 153,
        'pieces_restantes' => 12.0,
        'total_pieces' => 3684.0,
        'conditionnement' => 'Pack',
        'libelle_piece' => 'Bouteilles',
        'niveaux' => [
            [
                'conditionnement' => 'Pack',
                'libelle' => 'Bouteilles',
                'multiplicateur' => 24.0,
                'quantite' => 153,
            ],
        ],
    ]);
});
