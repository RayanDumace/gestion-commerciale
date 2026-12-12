<?php

it('affiche le conditionnement pour un pack et le libellé pour une pièce sans conversion dans le récapitulatif', function (string $componentPath) {
    $component = file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.$componentPath);

    expect($component)
        ->toContain('value="piece"')
        ->toMatch('/conditionnement(?:Article|Ligne)\(ligne\)\.sousConditionnement\?\.libelle/')
        ->toMatch('/conditionnement(?:Article|Ligne)\(ligne\)\.conditionnement/')
        ->toContain('totalConditionnement')
        ->not->toContain('conversionConditionnement');
})->with([
    'facture de vente directe' => 'resources/js/components/viewsExSafe/FactureVenteDirect.vue',
    'facture de vente directe comptable' => 'resources/js/components/viewsExSafe/comptabilite/FactureVenteDirect.vue',
]);

it('applique les libellés de pièce et de pack aux autres documents commerciaux', function (string $componentPath) {
    $component = file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.$componentPath);

    expect($component)
        ->toContain('conditionnementArticle')
        ->toContain('.libelle')
        ->toContain('.conditionnement');
})->with([
    'proforma' => 'resources/js/components/viewsExSafe/Proforma.vue',
    'bon de commande' => 'resources/js/components/viewsExSafe/BonCommande.vue',
    'consultation du bon de commande' => 'resources/js/components/viewsExSafe/ConsultBonCommande.vue',
    'facture avoir' => 'resources/js/components/viewsExSafe/FactureAvoir.vue',
]);

it('masque le multiplicateur dans les conversions affichées', function () {
    $helper = file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources/js/lib/conditionnement.ts');

    expect($helper)
        ->toContain('`— total : ${formaterNombre(quantiteNumerique * facteur)} ${details.libelle}`')
        ->not->toContain('`× ${formaterNombre(facteur)}');
});

it('transmet le nom du pack et le libellé de pièce séparément pour les deux types de factures des avoirs', function () {
    $controller = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/AvoirController.php');

    expect(substr_count($controller, "'conditionnement' => \$ligne->article->conditionnement_nom,"))->toBe(2)
        ->and(substr_count($controller, "'conditionnement_libelle' => \$ligne->article->conditionnement_libelle,"))->toBe(2)
        ->and($controller)->not->toContain("'conditionnement' => \$ligne->article->conditionnement_libelle,");
});
