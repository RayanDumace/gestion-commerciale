<?php

test('document searches keep an article available after it is selected on another line', function (string $relativePath): void {
    $source = file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.$relativePath);

    expect($source)
        ->not->toBeFalse()
        ->not->toContain('articlesDejaSelectionnes')
        ->not->toContain('.indeXAF(');
})->with([
    'stock entry' => 'resources/js/components/viewsExSafe/EntreeStock.vue',
    'proforma' => 'resources/js/components/viewsExSafe/Proforma.vue',
    'legacy proforma entry' => 'resources/js/components/viewsExSafe/SaisieProforma.vue',
    'direct sale invoice' => 'resources/js/components/viewsExSafe/FactureVenteDirect.vue',
    'accounting direct sale invoice' => 'resources/js/components/viewsExSafe/comptabilite/FactureVenteDirect.vue',
    'partial delivery note' => 'resources/js/components/viewsExSafe/BordereauLivraisonPartielle.vue',
    'delivery management' => 'resources/js/components/viewsExSafe/GestionLivraisons.vue',
    'proforma consultation' => 'resources/js/pages/viewsExSafe/ConsultProforma.vue',
    'purchase order consultation' => 'resources/js/components/viewsExSafe/ConsultBonCommande.vue',
    'stock output' => 'resources/js/components/viewsExSafe/SortieStock.vue',
]);

test('production entry details use the native array index lookup', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/EcrituresProduction.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('.indexOf(ecritureId)')
        ->not->toContain('.indeXAF(');
});

test('stock entry uses one canonical destination field and restores its label while editing', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/EntreeStock.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('form.value.entrepot_id = agence.id;')
        ->toContain("agenceDestinationSearch.value = agenceDestination?.libelle || '';")
        ->not->toContain('v-model="form.entrepot_id"');
});
