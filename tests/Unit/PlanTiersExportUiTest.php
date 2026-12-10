<?php

test('plan tiers export controls are available on the clients and suppliers screens', function (): void {
    $racine = dirname(__DIR__, 2);

    $clients = file_get_contents($racine.'/resources/js/components/viewsExSafe/ListeClient.vue');
    $fournisseurs = file_get_contents($racine.'/resources/js/components/achats/AchatsFournisseurs.vue');
    $modal = file_get_contents($racine.'/resources/js/components/shared/PlanTiersExportModal.vue');

    expect($clients)
        ->not->toBeFalse()
        ->toContain('PlanTiersExportModal')
        ->toContain('planTiersOpen = true')
        ->toContain(':filters="filtresPlanTiers"')
        ->toContain('/export/clients.${format}');

    expect($fournisseurs)
        ->not->toBeFalse()
        ->toContain('PlanTiersExportModal')
        ->toContain('planTiersOpen = true')
        ->toContain(':filters="filtresPlanTiers"');

    expect($modal)
        ->not->toBeFalse()
        ->toContain('/export/plan-tiers/${props.type}.${format.value}')
        ->toContain('inclure_inactifs')
        ->toContain('inclure_solde_zero')
        ->toContain('avec_soldes')
        ->toContain('ventilation');
});
