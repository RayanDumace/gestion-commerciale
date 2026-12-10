<?php

it('permet d’attribuer plusieurs agences à un transporteur via leurs UUID', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/Transporteur.vue');

    expect($source)
        ->toContain('interface Agence')
        ->toContain('agence_uuids: string[];')
        ->toContain("axiosInstance.get('/api/agences', { params: { all: 1 } })")
        ->toContain('const peutAttribuerAgence = computed')
        ->toContain('Agences de rattachement')
        ->toContain('Tout sélectionner')
        ->toContain('v-model="formTransporteur.agence_uuids"')
        ->toContain(':value="agence.uuid"')
        ->toContain('agence_uuids: [...formTransporteur.agence_uuids]')
        ->toContain('(source.agences || [])')
        ->toContain('.map((agence) => agence.uuid)');
});

it('filtre la liste des transporteurs par agence ou transporteurs globaux', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/Transporteur.vue');

    expect($source)
        ->toContain('agence_uuid: string;')
        ->toContain('v-model="filtres.agence_uuid"')
        ->toContain('Transporteurs globaux')
        ->toContain('params.sans_agence = 1')
        ->toContain('params.agence_uuid = filtres.agence_uuid')
        ->toContain('agencesAffichees(transporteur)')
        ->toContain('🌍 Globale');
});

it('regroupe les actions de chaque transporteur dans un menu contextuel', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/Transporteur.vue');

    expect($source)
        ->toContain('const ouvrirMenuActions = (event: MouseEvent, transporteur: Transporteur)')
        ->toContain('@click="ouvrirMenuActions($event, transporteur)"')
        ->toContain('<Teleport to="body">')
        ->toContain('executerAction(voirDetails)')
        ->toContain('executerAction(editerTransporteur)')
        ->toContain('executerAction(calculerTarif)')
        ->toContain('executerAction(supprimerTransporteur)')
        ->not->toContain('title="Modifier"');
});

it('place le menu d’actions au-dessus des fenêtres flottantes', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/Transporteur.vue');

    expect($source)
        ->toMatch('/z-\[9999\][^"]*w-60/s')
        ->toContain('z-[9998]')
        ->toContain('onBeforeUnmount')
        ->toContain("window.addEventListener('scroll', fermerMenuSurDefilement, true)")
        ->toContain('window.removeEventListener');
});
