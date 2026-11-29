<?php

it('confirme le démarrage d’une tournée dans un modal dédié', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('modalDemarrageTournee')
        ->toContain('tourneeADemarrer')
        ->toContain('enregistrementDemarrageTournee')
        ->toContain('confirmerDemarrageTournee')
        ->toContain('fermerDemarrageTournee')
        ->toContain('Démarrer la tournée')
        ->toContain('Le stock sera déduit pour chaque bordereau')
        ->toContain("notifier('success'")
        ->not->toContain('window.confirm');
});

it('exige un motif avant d’annuler une tournée', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('modalAnnulationTournee')
        ->toContain('tourneeAAnnuler')
        ->toContain('motifAnnulationTournee')
        ->toContain('enregistrementAnnulationTournee')
        ->toContain('confirmerAnnulationTournee')
        ->toContain('fermerAnnulationTournee')
        ->toContain("Motif d'annulation")
        ->toContain('!motifAnnulationTournee.trim()')
        ->toContain("notifier('warning'")
        ->toContain("notifier('error'")
        ->not->toContain('window.prompt');
});
