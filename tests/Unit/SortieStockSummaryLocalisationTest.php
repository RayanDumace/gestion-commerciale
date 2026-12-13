<?php

test("le résumé d'une sortie de stock affiche l'agence réellement sélectionnée", function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/SortieStock.vue');

    expect($source)
        ->not->toBeFalse()
        ->not->toContain('selectedAgence?.nom_agence')
        ->toContain('const localisationResume = computed')
        ->toContain('libelleLocalisation')
        ->toContain('{{ localisationResume || \'Obligatoire\' }}')
        ->toContain('agence?.libelle || agence?.nom_agence || agence?.nom_entrepot');
});
