<?php

it('affiche les articles et les détails complets dans le modal de détails de la livraison', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('Informations, articles et progression de la livraison.')
        ->toContain('Articles de la livraison')
        ->toContain('livraisonDetaillee.articles')
        ->toContain('quantiteTotaleDetailLivraison')
        ->toContain('Date de livraison')
        ->toContain('livraisonDetaillee.remarques_livraison')
        ->toContain('formaterQuantiteArticleLivraison')
        ->toContain('from-blue-600 via-indigo-600 to-indigo-700')
        ->toContain('rounded-3xl');
});
