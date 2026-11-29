<?php

it('sépare les livraisons directes et les tournées dans le suivi', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/SuiviLivraisons.vue');

    expect($source)
        ->toContain("axiosInstance.get('/suivi-livraisons/groupes'")
        ->toContain('const livraisonsDirectes = ref<LivraisonSuivi[]>([])')
        ->toContain('const tournees = ref<TourneeSuivi[]>([])')
        ->toContain('livraisonsDirectes.value = donnees.directes || []')
        ->toContain('tournees.value = donnees.tournees || []')
        ->toContain('basculerTournee')
        ->toContain('estTourneeOuverte')
        ->toContain('Tournées')
        ->toContain('Livraisons directes');
});

it('permet de télécharger le BL et de valider chaque livraison', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/SuiviLivraisons.vue');

    expect($source)
        ->toContain('const telechargerBl = ')
        ->toContain('getDownloadUrl(`/bordereaux-livraison/${livraison.bordereau_id}/pdf`)')
        ->toContain('const ouvrirValidationLivraison = ')
        ->toContain('const confirmerValidationLivraison = ')
        ->toContain('`/tournees/${livraison.tournee_id}/arrets/${livraison.id}/terminer`')
        ->toContain('`/suivi-livraisons/${livraison.id}/valider`')
        ->toContain('rapport_livraison')
        ->toContain('receptionnaire')
        ->toContain('Le rapport de livraison est obligatoire.');
});

it('démarre une tournée depuis le suivi après confirmation', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/SuiviLivraisons.vue');

    expect($source)
        ->toContain('const demarrerTourneeSuivi = ')
        ->toContain('`/tournees/${tournee.id}/commencer`')
        ->toContain('peutDemarrerTournee')
        ->toContain('Démarrer la tournée')
        ->not->toContain('window.confirm');
});
