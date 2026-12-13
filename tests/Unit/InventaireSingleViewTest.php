<?php

test("l'inventaire tient sur une seule vue avec détails, justification et exports", function (): void {
    $racine = dirname(__DIR__, 2);

    $source = file_get_contents($racine.'/resources/js/components/viewsExSafe/SaisieInventaire.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('voirDetails(inv.id)')
        ->toContain('ouvrirJustification(inv)')
        ->toContain('exporterPDF(inv.id)')
        ->toContain('exporterListeCSV')
        ->toContain('detailNonJustifies')
        ->toContain('Justifier les écarts');

    expect(file_exists($racine.'/resources/js/components/viewsExSafe/ListeInventaires.vue'))->toBeFalse();

    $routes = file_get_contents($racine.'/routes/exsafe.php');

    expect($routes)
        ->not->toBeFalse()
        ->not->toContain('liste-inventaires')
        ->not->toContain('ListeInventaires');

    $accueil = file_get_contents($racine.'/resources/js/pages/Accueil.vue');

    expect($accueil)
        ->not->toBeFalse()
        ->not->toContain('Liste inventaires')
        ->toContain("'Saisie inventaire': 'SaisieInventaire'");

    $permissions = file_get_contents($racine.'/resources/js/utils/menuPermissions.js');

    expect($permissions)
        ->not->toBeFalse()
        ->not->toContain("'Liste inventaires'");
});
