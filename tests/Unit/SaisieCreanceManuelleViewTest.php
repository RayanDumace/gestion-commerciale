<?php

function sourceSaisieCreanceManuelle(): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/SaisieCreanceManuelle.vue');

    expect($source)->not->toBeFalse();

    return $source;
}

test('la vue saisie créance manuelle a un design moderne et structuré', function (): void {
    $source = sourceSaisieCreanceManuelle();

    expect($source)
        ->toContain('Nouvelle créance manuelle')
        ->toContain('Retour aux créances')
        ->toContain('Résumé')
        ->toContain('field-input')
        ->toContain('field-label')
        ->toContain('Enregistrer la créance')
        ->toContain('Client & contexte')
        ->toContain('Informations facture')
        ->toContain('Montants')
        ->toContain('Statut & commentaires');
});

test('la liste des créances manuelles est paginée et responsive', function (): void {
    $source = sourceSaisieCreanceManuelle();

    expect($source)
        ->toContain('PaginationSimple')
        ->toContain('per_page: 10')
        ->toContain('md:table-cell')
        ->toContain('lg:table-cell')
        ->toContain('Aucune créance trouvée')
        ->not->toContain('per_page: 15');
});

test('la saisie créance manuelle conserve la confirmation et le flux d enregistrement', function (): void {
    $source = sourceSaisieCreanceManuelle();

    expect($source)
        ->toContain("Confirmer l'enregistrement")
        ->toContain('confirmerEnregistrement')
        ->toContain('chargerListeCreances(1)')
        ->toContain('/api/suivi-creances')
        ->toContain('showModalConfirmation');
});
