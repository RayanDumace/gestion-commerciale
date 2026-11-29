<?php

test('le formulaire de facture remplace les alertes par des modales et des toasts', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    expect($component)
        ->not->toMatch('/\balert\s*\(/')
        ->not->toMatch('/\bconfirm\s*\(/')
        ->not->toMatch('/\bprompt\s*\(/')
        ->toContain('showRecapModal')
        ->toContain('Récapitulatif de la facture')
        ->toContain('@click="confirmerFacture"')
        ->toContain('showResetConfirm')
        ->toContain('Réinitialiser le formulaire ?')
        ->toContain('demanderReinitialisation')
        ->toContain('confirmerReinitialisation')
        ->toContain('window.$toast?.success')
        ->toContain('window.$toast?.error')
        ->toContain('z-[1200]');
});

test('la consultation des factures remplace les dialogues natifs par des modales', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultFacture.vue');

    expect($component)
        ->not->toMatch('/\balert\s*\(/')
        ->not->toMatch('/\bconfirm\s*\(/')
        ->not->toMatch('/\bprompt\s*\(/')
        ->toContain('showConfirmationModal')
        ->toContain('Confirmer la facture')
        ->toContain('confirmerFactureSelectionnee')
        ->toContain('showValidationModal')
        ->toContain('Valider la facture')
        ->toContain('ouvrirModalCaisse')
        ->toContain('window.$toast?.success')
        ->toContain('z-[1200]')
        ->toContain('v-if="selectedFacture"')
        ->not->toContain('Mode: {{ isActionMode');
});

test('la suppression de la liste masque localement la facture sans suppression en base', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultFacture.vue');

    expect($component)
        ->toContain('@click.stop="ouvrirSuppressionFacture(facture)"')
        ->toContain(':disabled="!peutMasquerFacture(facture)"')
        ->toContain('v-if="showSuppressionModal && factureASupprimer"')
        ->toContain('@click="supprimerFactureDeLaListe"')
        ->toContain("'factures:masquees-liste'")
        ->toContain('window.sessionStorage.setItem')
        ->toContain('Aucune donnée n’a été supprimée')
        ->not->toContain('axiosInstance.delete(');
});

test('la modification d’une facture ouvre une fenêtre flottante et non un overlay dédié', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultFacture.vue');

    expect($component)
        ->toContain("defineEmits(['fermer', 'updated', 'open-window'])")
        ->toContain("viewName: 'FactureVenteDirect'")
        ->toContain('props: { initialDocument: data, editMode: true }')
        ->not->toContain('factureAModifier')
        ->not->toContain('<FactureVenteDirect');
});

test('les modales d’action de la liste ne sont pas imbriquées dans la modale de détail', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultFacture.vue');

    $detailModal = strpos($component, 'v-if="selectedFacture"');
    $detailTeleportEnd = strpos($component, '</Teleport>', $detailModal);
    $confirmationModal = strpos($component, 'v-if="showConfirmationModal && factureAConfirmer"');
    $validationModal = strpos($component, 'v-if="showValidationModal && factureAValider"');
    $suppressionModal = strpos($component, 'v-if="showSuppressionModal && factureASupprimer"');

    expect($detailModal)
        ->toBeGreaterThan(-1)
        ->and($detailTeleportEnd)
        ->toBeGreaterThan($detailModal)
        ->and($confirmationModal)
        ->toBeGreaterThan($detailTeleportEnd)
        ->and($validationModal)
        ->toBeGreaterThan($detailTeleportEnd)
        ->and($suppressionModal)
        ->toBeGreaterThan($detailTeleportEnd);
});
