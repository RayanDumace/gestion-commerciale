<?php

it('ouvre le formulaire de nouveau bordereau dans un modal', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('@click="ouvrirModalBordereau()"')
        ->toContain('<!-- Modal de création de bordereau -->')
        ->toContain('v-if="afficherFormulaireBordereau"')
        ->toMatch('/<!-- Modal de création de bordereau -->.*?fixed inset-0.*?overflow-y-auto/s')
        ->toContain('Nouveau bordereau')
        ->toContain('@submit.prevent="creerBordereau"')
        ->toContain('fermerFormulaireBordereau()');
});

it('garde la prévisualisation du bordereau au-dessus du modal de création', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('<!-- Modal Prévisualisation Bordereau -->')
        ->toMatch('/modalPrevisualisation.*?z-\[80\]/s');
});

it('affiche un toast et un modal de succès après la création d’un bordereau', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain("notifier('success', 'Bordereau créé avec succès.')")
        ->toContain('modalSuccesBordereau')
        ->toContain('bordereauCree')
        ->toContain('Bordereau créé')
        ->toContain('Imprimer le bordereau')
        ->not->toContain("alert('Bordereau créé avec succès!');");
});

it('remplace les alertes par un modal de message réutilisable', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('const modalMessage = ref({')
        ->toContain("const afficherMessage = (type, titre, message, details = '') => {")
        ->toContain('modalMessage.visible')
        ->toContain('Compris')
        ->toContain('modalConfirmationAction')
        ->toContain('modalAnnulationBordereau')
        ->not->toContain('alert(')
        ->not->toContain('confirm(')
        ->not->toContain('prompt(');
});

it('ouvre le formulaire de nouvelle livraison dans un modal', function (): void {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('@click="ouvrirModalLivraison()"')
        ->toContain('<!-- Modal de création de livraison -->')
        ->toContain('v-if="afficherFormulaireLivraison"')
        ->toMatch('/<!-- Modal de création de livraison -->.*?fixed inset-0.*?overflow-y-auto/s')
        ->toContain('Nouvelle livraison')
        ->toContain('@submit.prevent="demanderConfirmationCreationLivraison"');
});
