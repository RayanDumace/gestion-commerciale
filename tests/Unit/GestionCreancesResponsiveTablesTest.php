<?php

function sourceGestionCreances(): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/GestionCreances.vue');

    expect($source)->not->toBeFalse();

    return $source;
}

test('les tableaux de créances épinglent la colonne actions pour la garder visible', function (): void {
    $source = sourceGestionCreances();

    expect($source)
        ->toContain('tableau-creances min-w-full')
        ->toContain('<style scoped>')
        ->toContain('.tableau-creances th:last-child')
        ->toContain('.tableau-creances td:last-child')
        ->toContain('position: sticky')
        ->toContain('right: 0')
        ->toContain('.tableau-creances thead th:last-child')
        ->toContain('.tableau-creances tbody td:last-child');
});

test('les tableaux de créances masquent les colonnes secondaires sur petit écran', function (): void {
    $source = sourceGestionCreances();

    expect($source)
        ->toContain('md:table-cell')
        ->toContain('lg:table-cell')
        ->toContain('xl:table-cell')
        ->toContain('md:hidden')
        ->toContain('@media (max-width: 767px)')
        ->toContain('padding-left: 0.5rem');
});

test('les tableaux de créances conservent la pagination et les états de chargement', function (): void {
    $source = sourceGestionCreances();

    expect($source)
        ->toContain('PaginationSimple')
        ->toContain(':pagination="pagination.echeances"')
        ->toContain(':pagination="pagination.clients"')
        ->toContain(':pagination="pagination.paiements"')
        ->toContain(':pagination="pagination.recouvrement"')
        ->toContain(':pagination="pagination.soldees"')
        ->toContain('chargement.echeances && echeances.length === 0')
        ->toContain('Aucune échéance');
});

test('les échéances proposent un filtre et une colonne type de créance extensibles', function (): void {
    $source = sourceGestionCreances();

    expect($source)
        ->toContain('🧾 Type de créance')
        ->toContain('v-model="filtres.type_creance"')
        ->toContain("valeur: 'manuelle'")
        ->toContain("valeur: 'vente'")
        ->toContain("valeur: 'location'")
        ->toContain("params.append('type_creance'")
        ->toContain('filtres.value.type_creance,')
        ->toContain("type_creance: '',")
        ->toContain('type_creance: creance.type_creance')
        ->toContain('libelleTypeCreance(echeance.type_creance)')
        ->toContain('classeTypeCreance(echeance.type_creance)')
        ->toContain("reinitialiserPage('echeances');");
});
