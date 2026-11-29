<?php

it('affiche tous les statuts de livraison dans les compteurs et les cartes', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('stats.livraisons_en_preparation')
        ->toContain('stats.livraisons_assignees')
        ->toContain('stats.livraisons_en_cours')
        ->toContain('stats.livraisons_terminees')
        ->toContain('stats.livraisons_annulees')
        ->toContain('stats.total_livraisons')
        ->toContain('En préparation')
        ->toContain('Annulées')
        ->toContain('xl:grid-cols-7');
});

it('ne confond pas le type de livraison complète avec le statut dans la liste', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain("livraison.type !== 'complete'")
        ->toContain('getStatutLivraisonLabel(livraison.statut)');
});
