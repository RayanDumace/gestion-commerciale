<?php

test('le formulaire proforma est compact et sans aides ni alertes natives', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($component)
        ->toContain('eyebrow="Gestion commerciale · Ventes"')
        ->toContain("modeEdition ? 'Modifier le Proforma' : 'Nouveau Proforma'")
        ->toContain('compact')
        ->not->toContain('subtitle="Préparez une offre commerciale')
        ->not->toContain('description="Renseignez le client et l’agence')
        ->not->toContain('description="Le stock affiché est indicatif')
        ->not->toContain('description="Ajustez les remises et taxes')
        ->not->toContain('subtitle="Aperçu du proforma"')
        ->not->toContain('Paiement après validation')
        ->not->toContain('Mode de paiement, acompte et solde seront définis')
        ->not->toContain('alert(')
        ->not->toContain('confirm(')
        ->not->toContain('prompt(')
        ->toContain('window.$toast?.success')
        ->toContain('window.$toast?.warning')
        ->toContain('window.$toast?.error');

    expect(preg_match_all('/\bcompact\b(?!\s*:)/', $component))->toBeGreaterThanOrEqual(4);
});

test('les champs du proforma sont alignés sur une ligne', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($component)
        ->toContain('<div class="space-y-2">')
        ->toContain('Type de client</label>')
        ->toContain('Client enregistré')
        ->toContain('Client comptoir')
        ->toContain('Rechercher un commercial…')
        ->toContain('Nom complet du client')
        ->toContain('Agence / dépôt')
        ->toContain('Tarifs disponibles')
        ->toContain('aria-label="Article"')
        ->toContain('aria-label="Quantité"')
        ->toContain('🔹 1 {{')
        ->toContain('📦 1 {{')
        ->not->toContain('md:col-span-12')
        ->not->toContain('Sélectionnez d’abord une agence pour ajouter des articles.');
});

test('les modales proforma sont téléportées au-dessus du formulaire', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($component)
        ->toContain('<Teleport to="body">')
        ->toContain('v-if="showRecapModal"')
        ->toContain('v-if="showResetConfirm"')
        ->toContain('@click.self="showRecapModal = false"')
        ->toContain('@click.self="showResetConfirm = false"')
        ->toContain('@click="confirmerReinitialisation"')
        ->toContain('z-[1200]')
        ->not->toContain('z-50 flex items-center justify-center');

    expect(substr_count($component, '</Teleport>'))->toBeGreaterThanOrEqual(2);

    expect($component)
        ->toContain("activeModal === 'client-agence'")
        ->toContain("activeModal === 'articles-taxes'");
});

test('la modification du proforma ouvre une fenêtre flottante et non un plein écran', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultProforma.vue');

    expect($component)
        ->toContain('useOpenWindow')
        ->toContain("defineEmits(['fermer', 'updated', 'open-window'])")
        ->toContain('requestOpenWindow({')
        ->toContain("viewName: 'Proforma'")
        ->toContain('props: { proformaId: proforma.id }')
        ->not->toContain('Modification complète du Proforma')
        ->not->toContain('modalModification && proformaEnModification')
        ->not->toContain('<Proforma :proforma-id="proformaEnModification.id"');
});

test('les details proforma affichent le montant facture sans remise tva ni total ht', function (): void {
    $composant = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultProforma.vue');
    $page = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/viewsExSafe/ConsultProforma.vue');

    expect($composant)
        ->toContain('Prix unitaire')
        ->toContain('prixUnitaireFactureLigneDetail(ligne)')
        ->toContain('totalFactureLigneDetail(ligne)')
        ->toContain('const totalFactureLigneDetail')
        ->toContain('Number(ligne?.total_ligne_ttc)')
        ->not->toContain('Remise</th>')
        ->not->toContain('TVA</th>')
        ->not->toContain('Total HT</th>');

    expect($page)
        ->toContain('Prix unitaire')
        ->toContain('prixUnitaireFactureLigne(ligne)')
        ->toContain('const prixUnitaireFactureLigne')
        ->not->toContain('Remise</th>')
        ->not->toContain('TVA</th>')
        ->not->toContain('Total HT</th>');
});

test('le modal details proforma utilise un design moderne et accessible', function (): void {
    $fichiers = [
        file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultProforma.vue'),
        file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/viewsExSafe/ConsultProforma.vue'),
    ];

    foreach ($fichiers as $fichier) {
        expect($fichier)
            ->toContain('<Teleport to="body">')
            ->toContain('aria-labelledby="proforma-details-title"')
            ->toContain('aria-modal="true"')
            ->toContain('bg-slate-950/60')
            ->toContain('backdrop-blur-md')
            ->toContain('rounded-2xl')
            ->toContain('from-indigo-600')
            ->toContain('@click.self="modalDetails = false"')
            ->toContain('Récapitulatif')
            ->toContain('rounded-full bg-white/15')
            ->toContain('hover:bg-indigo-50/40');
    }
});

test('les actions proforma utilisent des modals de confirmation sans alertes natives', function (): void {
    $fichiers = [
        file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultProforma.vue'),
        file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/viewsExSafe/ConsultProforma.vue'),
    ];

    foreach ($fichiers as $fichier) {
        expect($fichier)
            ->toContain("import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';")
            ->toContain('<ConfirmDialog')
            ->toContain('const demanderConfirmation =')
            ->toContain("title: 'Valider ce proforma ?'")
            ->toContain("title: 'Annuler ce proforma ?'")
            ->toContain("confirmLabel: 'Valider le proforma'")
            ->toContain("confirmLabel: 'Annuler le proforma'")
            ->toContain('window.$toast?.success')
            ->not->toContain('alert(')
            ->not->toContain('confirm(')
            ->not->toContain('prompt(');
    }
});
