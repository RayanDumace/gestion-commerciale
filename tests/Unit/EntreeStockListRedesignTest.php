<?php

test('stock entry list groups row actions into a floating three-dot menu', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/EntreeStock.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('toggleActionsMenu(entree?.id, $event)')
        ->toContain('aria-label="Plus d’actions"')
        ->toContain('const entreeActionsOuverte = computed(')
        ->toContain(':style="{ top: actionsMenuPosition.top + \'px\', left: actionsMenuPosition.left + \'px\' }"')
        ->toContain('Voir les détails')
        ->toContain('Valider l’entrée')
        ->toContain('Voir le motif de rejet')
        ->toContain('fixed inset-0 z-[2000]')
        ->toContain('fixed z-[2010]');
});

test('stock entry list uses a modern filter and statistics layout', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/EntreeStock.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('const statutOptions = [')
        ->toContain('v-for="option in statutOptions"')
        ->toContain('@click="filtersOpen = !filtersOpen"')
        ->toContain('const filtresAvancesActifs = computed(')
        ->toContain('const pageTitle = computed(')
        ->toContain('const modeBadgeClass = computed(')
        ->toContain('@click="reinitialiserFiltres"')
        ->toContain('Unités totales');
});

test('stock entry destructive actions use an in-app confirmation instead of native dialogs', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/EntreeStock.vue');

    expect($source)
        ->not->toBeFalse()
        ->not->toContain("confirm('Supprimer cette entrée ?')")
        ->not->toContain('alert(')
        ->toContain('function demanderConfirmation(')
        ->toContain('async function executerConfirmation()')
        ->toContain('const confirmationAction = ref(null);')
        ->toContain('Rejeter l’entrée en stock')
        ->toContain('rejetEnCours')
        ->toContain('window.$toast?.success');
});
