<?php

it('confirme la création d’une livraison via un modal avant enregistrement', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('@submit.prevent="demanderConfirmationCreationLivraison"')
        ->toContain('modalConfirmationCreationLivraison')
        ->toContain('demanderConfirmationCreationLivraison')
        ->toContain('fermerModalConfirmationCreationLivraison')
        ->toContain('confirmerCreationLivraison')
        ->toContain('Confirmer la création')
        ->toContain('Créer la livraison')
        ->toContain('En préparation')
        ->toContain('Articles à vérifier')
        ->toContain('v-for="(article, index) in formLivraison.articles"')
        ->not->toContain("alert('Livraison créée avec succès!')")
        ->not->toContain('@submit.prevent="creerLivraison"');
});
