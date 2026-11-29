<?php

function source(string $relativePath): string
{
    return file_get_contents(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.$relativePath);
}

test('le formulaire de bon de commande remplace les alertes par des modales et des toasts', function () {
    $component = source('resources/js/components/viewsExSafe/BonCommande.vue');

    expect($component)
        ->not->toMatch('/\balert\s*\(/')
        ->not->toMatch('/\bconfirm\s*\(/')
        ->not->toMatch('/\bprompt\s*\(/')
        ->toContain('showRecapModal')
        ->toContain('confirmerEnregistrement')
        ->toContain('Récapitulatif du bon de commande')
        ->toContain('showResetConfirm')
        ->toContain('Réinitialiser le formulaire ?')
        ->toContain('window.$toast?.success')
        ->toContain('window.$toast?.error')
        ->toContain('z-[1200]')
        ->not->toContain('z-[200]');
});

test('la consultation des bons de commande remplace les dialogues natifs par des modales', function () {
    $component = source('resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    expect($component)
        ->not->toMatch('/\balert\s*\(/')
        ->not->toMatch('/\bconfirm\s*\(/')
        ->not->toMatch('/\bprompt\s*\(/')
        ->toContain('showConfirmationModal')
        ->toContain('Confirmer le bon de commande')
        ->toContain('showAnnulationModal')
        ->toContain('Motif d’annulation')
        ->toContain('motifAnnulation.value.trim()')
        ->toContain('window.$toast?.success')
        ->toContain('z-[1200]')
        ->toContain('v-if="modalDetail"')
        ->toContain('v-if="showNoteListeModal"')
        ->not->toContain('z-[200]');
});

test('les modales d’action de la liste ne sont pas imbriquées dans la modale de note', function () {
    $component = source('resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    $noteModal = strpos($component, 'v-if="showNoteListeModal"');
    $noteTeleportEnd = strpos($component, '</Teleport>', $noteModal);
    $confirmationModal = strpos($component, 'v-if="showConfirmationModal && bcConfirmation"');
    $annulationModal = strpos($component, 'v-if="showAnnulationModal && bcAnnulation"');

    expect($noteModal)
        ->toBeGreaterThan(-1)
        ->and($noteTeleportEnd)
        ->toBeGreaterThan($noteModal)
        ->and($confirmationModal)
        ->toBeGreaterThan($noteTeleportEnd)
        ->and($annulationModal)
        ->toBeGreaterThan($noteTeleportEnd);
});

test('la suppression de la liste masque localement le bon sans suppression en base', function () {
    $component = source('resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    expect($component)
        ->toContain('@click="ouvrirSuppressionBC(bc)"')
        ->toContain(':disabled="!peutMasquerBC(bc)"')
        ->toContain("bc?.statut_livraison !== 'en_cours'")
        ->toContain('v-if="showSuppressionModal && bcSuppression"')
        ->toContain('Retirer ce bon de commande de la liste ?')
        ->toContain('@click="supprimerBCDeLaListe"')
        ->toContain('bonsCommandesMasques.value = new Set')
        ->toContain('window.sessionStorage.setItem')
        ->toContain('Aucune donnée n’a été supprimée')
        ->not->toContain('axiosInstance.delete(');
});

test('la modification ouvre une fenêtre flottante et non un overlay dédié', function () {
    $component = source('resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    expect($component)
        ->toContain("defineEmits(['fermer', 'updated', 'open-window'])")
        ->toContain("viewName: 'BonCommande'")
        ->toContain('props: { initialDocument: data, editMode: true }')
        ->not->toContain('modalModification && bcEnModification')
        ->not->toContain('<BonCommande :initial-document="bcEnModification" edit-mode');
});

test('les fenêtres flottantes relaient les demandes d’ouverture avec leurs props', function () {
    $floatingWindow = source('resources/js/components/ui/FloatingWindow.vue');
    $accueil = source('resources/js/pages/Accueil.vue');

    expect($floatingWindow)
        ->toContain("'open-window'")
        ->toContain('provide(OpenWindowKey, (payload) => {')
        ->toContain("emit('open-window', payload);")
        ->toContain('zIndex: props.isActive ? 1000')
        ->and($accueil)
        ->toContain('props?: Record<string, any>;')
        ->toContain(':props="win.props"')
        ->toContain('function handleOpenWindow(payload: OpenWindowPayload): void')
        ->toContain('@open-window="handleOpenWindow"');
});
