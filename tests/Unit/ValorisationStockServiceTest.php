<?php

use App\Services\ValorisationStockService;

test('le CMP pondère les entrées et reprend le dernier prix connu', function (): void {
    $service = new ValorisationStockService;

    $resolution = $service->resoudreCouts([
        ['id' => 1, 'quantite' => 100, 'prix_achat' => 1000, 'date' => '2026-01-01'],
        ['id' => 2, 'quantite' => 50, 'prix_achat' => 0, 'date' => '2026-01-02'],
        ['id' => 3, 'quantite' => 25, 'prix_achat' => 2000, 'date' => '2026-01-03'],
    ]);

    expect($resolution['cmp'])->toBe(1142.8571)
        ->and($resolution['quantite_valorisee'])->toBe(175.0)
        ->and($resolution['estimees'])->toBe(1)
        ->and($resolution['sans_prix'])->toBe(0)
        ->and($resolution['dernier_prix'])->toBe(2000.0);
});

test('le CMP bascule sur le prix article puis signale les entrées sans aucun coût', function (): void {
    $service = new ValorisationStockService;

    $avecPrixArticle = $service->resoudreCouts([
        ['id' => 1, 'quantite' => 10, 'prix_achat' => null, 'date' => '2026-01-01'],
    ], 500);

    expect($avecPrixArticle['cmp'])->toBe(500.0)
        ->and($avecPrixArticle['estimees'])->toBe(1)
        ->and($avecPrixArticle['sans_prix'])->toBe(0);

    $sansAucunPrix = $service->resoudreCouts([
        ['id' => 1, 'quantite' => 10, 'prix_achat' => null, 'date' => '2026-01-01'],
    ]);

    expect($sansAucunPrix['cmp'])->toBeNull()
        ->and($sansAucunPrix['sans_prix'])->toBe(1)
        ->and($sansAucunPrix['dernier_prix'])->toBeNull();
});

test('le calcul de ligne expose la valeur standard et les écarts', function (): void {
    $service = new ValorisationStockService;

    $ligne = $service->calculerLigne([
        ['id' => 1, 'quantite' => 100, 'prix_achat' => 1000, 'date' => '2026-01-01'],
        ['id' => 2, 'quantite' => 50, 'prix_achat' => 0, 'date' => '2026-01-02'],
    ], 10, 1200, 0);

    expect($ligne['cmp_unitaire'])->toBe(1000.0)
        ->and($ligne['valeur_cmp'])->toBe(10000.0)
        ->and($ligne['standard_unitaire'])->toBe(1200.0)
        ->and($ligne['valeur_standard'])->toBe(12000.0)
        ->and($ligne['ecart_unitaire'])->toBe(200.0)
        ->and($ligne['ecart_valeur'])->toBe(2000.0)
        ->and($ligne['cout_estime'])->toBeTrue()
        ->and($ligne['sans_cout'])->toBeFalse();
});

test("le prix pack est ramené au prix de l'unité de base", function (): void {
    $service = new ValorisationStockService;
    $conditionnement = [
        'conditionnement' => 'Palettes',
        'libelle' => 'Palettes',
        'multiplicateur' => 24,
        'sous_conditionnement' => ['conditionnement' => 'bouteilles', 'libelle' => 'Btlles', 'multiplicateur' => 1],
    ];

    expect($service->prixBaseUnitaire(
        ['prix_achat' => 14486.92, 'unite' => 'carton', 'multiplicateur' => null],
        $conditionnement,
        'Btlles',
        600.0,
    ))->toBe(603.6217)
        ->and($service->prixBaseUnitaire(
            ['prix_achat' => 603.62, 'unite' => 'Btlles', 'multiplicateur' => 24],
            $conditionnement,
            'Btlles',
            600.0,
        ))->toBe(603.62)
        ->and($service->prixBaseUnitaire(
            ['prix_achat' => 603.62, 'unite' => 'Btlles', 'multiplicateur' => null],
            $conditionnement,
            'Btlles',
            600.0,
        ))->toBe(603.62)
        ->and($service->prixBaseUnitaire(
            ['prix_achat' => 500, 'unite' => 'carton', 'multiplicateur' => null],
            ['conditionnement' => 'Carton', 'libelle' => 'Carton', 'multiplicateur' => 1],
            'carton',
            500.0,
        ))->toBe(500.0)
        ->and($service->prixBaseUnitaire(
            ['prix_achat' => 14486.92, 'unite' => 'carton', 'multiplicateur' => null],
            $conditionnement,
            'Btlles',
        ))->toBe(14486.92);
});

test("un ancien prix sous la référence reste un prix à l'unité de base", function (): void {
    $service = new ValorisationStockService;
    $conditionnement = [
        'conditionnement' => 'Palettes',
        'libelle' => 'Palettes',
        'multiplicateur' => 24,
        'sous_conditionnement' => ['conditionnement' => 'bouteilles', 'libelle' => 'Btlles', 'multiplicateur' => 1],
    ];

    expect($service->prixBaseUnitaire(
        ['prix_achat' => 850, 'unite' => 'carton', 'multiplicateur' => null],
        $conditionnement,
        'Btlles',
        600.0,
    ))->toBe(850.0)
        ->and($service->prixBaseUnitaire(
            ['prix_achat' => 14486.92, 'unite' => 'carton', 'multiplicateur' => null],
            $conditionnement,
            'Btlles',
            600.0,
        ))->toBe(603.6217);
});

test('le CMUP déduit les sorties de la valeur du stock', function (): void {
    $service = new ValorisationStockService;

    $resolution = $service->resoudreCouts(
        [
            ['id' => 1, 'quantite' => 100, 'prix_achat' => 1000, 'date' => '2026-01-01'],
            ['id' => 2, 'quantite' => 100, 'prix_achat' => 200, 'date' => '2026-01-03'],
        ],
        null,
        [
            ['id' => 1, 'quantite' => 100, 'date' => '2026-01-02'],
        ],
    );

    expect($resolution['cmp'])->toBe(200.0)
        ->and($resolution['quantite_entrees'])->toBe(200.0)
        ->and($resolution['valeur_entrees'])->toBe(120000.0)
        ->and($resolution['quantite_sorties'])->toBe(100.0)
        ->and($resolution['valeur_sorties'])->toBe(100000.0)
        ->and($resolution['quantite_restante'])->toBe(100.0)
        ->and($resolution['valeur_restante'])->toBe(20000.0)
        ->and($resolution['mouvements'][1]['prix_retenu'])->toBe(1000.0)
        ->and($resolution['mouvements'][2]['cmp_apres'])->toBe(200.0);
});

test('une sortie partielle conserve le CMUP courant', function (): void {
    $service = new ValorisationStockService;

    $resolution = $service->resoudreCouts(
        [
            ['id' => 1, 'quantite' => 100, 'prix_achat' => 1000, 'date' => '2026-01-01'],
            ['id' => 2, 'quantite' => 100, 'prix_achat' => 200, 'date' => '2026-01-03'],
        ],
        null,
        [
            ['id' => 1, 'quantite' => 50, 'date' => '2026-01-02'],
        ],
    );

    expect($resolution['cmp'])->toBe(466.6667)
        ->and($resolution['quantite_restante'])->toBe(150.0)
        ->and($resolution['valeur_restante'])->toBe(70000.0);
});

test('la valorisation est exposée avec écran, routes et permission dédiés', function (): void {
    $racine = dirname(__DIR__, 2);

    expect(file_exists($racine.'/resources/js/components/viewsExSafe/ValorisationStock.vue'))->toBeTrue()
        ->and(file_exists($racine.'/resources/js/pages/viewsExSafe/ValorisationStock.vue'))->toBeTrue()
        ->and(file_exists($racine.'/app/Services/ValorisationStockService.php'))->toBeTrue();

    $vue = file_get_contents($racine.'/resources/js/components/viewsExSafe/ValorisationStock.vue');

    expect($vue)
        ->not->toBeFalse()
        ->toContain('Voir le détail du calcul')
        ->toContain('Détail du calcul')
        ->toContain('P.U. retenu');

    $routes = file_get_contents($racine.'/routes/exsafe.php');

    expect($routes)
        ->not->toBeFalse()
        ->toContain("'valorisation-stock'")
        ->toContain('/detail/{article}')
        ->toContain('/export/csv')
        ->toContain('/export/pdf');

    $accueil = file_get_contents($racine.'/resources/js/pages/Accueil.vue');

    expect($accueil)
        ->not->toBeFalse()
        ->toContain('Valorisation du stock')
        ->toContain("'Valorisation du stock': 'ValorisationStock'");

    $permissions = file_get_contents($racine.'/resources/js/utils/menuPermissions.js');

    expect($permissions)
        ->not->toBeFalse()
        ->toContain("'Valorisation du stock': ['view.valorisation_stock']");
});
