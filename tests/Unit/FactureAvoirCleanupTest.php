<?php

test('le formulaire avoir est compact et sans aides ni alertes natives', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureAvoir.vue');

    expect($component)
        ->toContain('eyebrow="Gestion commerciale · Avoirs"')
        ->toContain("modeEdition ? 'Modifier l’avoir' : 'Nouvel avoir client'")
        ->toContain('compact')
        ->not->toContain('subtitle="Créez un avoir lié à une facture')
        ->not->toContain('description="Renseignez la date')
        ->not->toContain('description="Le motif conditionne')
        ->not->toContain('description="Sélectionnez les lignes')
        ->not->toContain('description="Corrigez les prix')
        ->not->toContain('description="Les quantités restent fixes')
        ->not->toContain('description="Saisissez directement le montant')
        ->not->toContain('description="Les montants sont calculés')
        ->not->toContain('description="Expliquez le contexte')
        ->not->toContain('📍 Disponible dans :')
        ->not->toContain('alert(')
        ->not->toContain('confirm(')
        ->not->toContain('prompt(')
        ->toContain('window.$toast?.success')
        ->toContain('window.$toast?.warning')
        ->toContain('window.$toast?.error');

    expect(preg_match_all('/\bcompact\b(?!\s*:)/', $component))->toBe(11);
});

test('les modales avoir sont téléportées et la liste des avoirs est déportée vers le suivi', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureAvoir.vue');

    expect($component)
        ->toContain('<Teleport to="body">')
        ->toContain('v-if="showResetConfirm"')
        ->toContain('@click="confirmerReinitialisation"')
        ->toContain('v-if="modalPreviewOuvert"')
        ->toContain('z-[1200]')
        ->not->toContain('class="fixed inset-0 z-50')
        ->not->toContain('Avoirs récents')
        ->not->toContain('avoirsValides')
        ->not->toContain('chargerAvoirs')
        ->not->toContain('modalDetailsOuvert')
        ->not->toContain('modalValidationOuvert')
        ->not->toContain('modalAnnulationOuvert');

    expect(substr_count($component, '</Teleport>'))->toBe(3);
});

test('l’avoir présente des résumés et des formulaires en modales', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureAvoir.vue');

    expect($component)
        ->toContain('title="Informations, facture & motif"')
        ->toContain('title="Articles, montants & observations"')
        ->toContain("ouvrirModal('informations')")
        ->toContain("ouvrirModal('articles')")
        ->toContain("activeModal === 'informations'")
        ->toContain("activeModal === 'articles'")
        ->toContain('function annulerModal()')
        ->toContain('function validerModal()')
        ->toContain('modal-avoir-informations-title')
        ->toContain('modal-avoir-articles-title')
        ->toContain('clientAvoirNom')
        ->toContain('motifAvoirDescription')
        ->toContain('observationsAvoirManquantes')
        ->not->toContain('<form id="avoir-form"');
});
