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

    expect(substr_count($component, '</Teleport>'))->toBe(2);
});
