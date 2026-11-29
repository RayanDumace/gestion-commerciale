<?php

it('annule une livraison via un modal de confirmation avec motif', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('modalAnnulationLivraison')
        ->toContain('ouvrirModalAnnulationLivraison')
        ->toContain('confirmerAnnulationLivraison')
        ->toContain('motifAnnulationLivraison')
        ->toContain('Motif de l\'annulation')
        ->not->toContain('ANNULATION DE LA LIVRAISON')
        ->not->toContain("Confirmer l'annulation de la livraison");
});
