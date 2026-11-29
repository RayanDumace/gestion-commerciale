<?php

function caisseSource(string $chemin): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/'.$chemin);

    expect($source)->not->toBeFalse();

    return $source;
}

it('provides a unified caisse workspace with internal navigation', function () {
    $source = caisseSource('resources/js/pages/Caisse/Workspace.vue');

    expect($source)
        ->toStartWith('<template>')
        ->toContain('<script setup lang="ts">')
        ->toContain("from '@/composables/useCaisseWorkspace'")
        ->toContain("from '@/composables/useDataRefresh'")
        ->toContain("from '@inertiajs/vue3'")
        ->toContain('ongletInitial')
        ->toContain('compact')
        ->toContain('router.visit(`/caisse/${cle}`')
        ->toContain('SynthesePanel')
        ->toContain('OperationPanel')
        ->toContain('MouvementsPanel')
        ->toContain('ValidationPanel')
        ->toContain('CloturePanel')
        ->toContain('CaisseContextBar')
        ->toContain('CaisseKpiStrip')
        ->toContain('CaisseMovementDrawer')
        ->toContain('notification.visible')
        ->toContain('raccourciClavier')
        ->toContain('await chargerContexte();')
        ->not->toContain('await Promise.all([chargerMouvements(), chargerFileValidation()')
        ->not->toContain('console.log(');
});

it('splits the caisse module into reusable components and domain composables', function () {
    $composants = [
        'CaisseContextBar.vue',
        'CaisseKpiStrip.vue',
        'CaisseFilterBar.vue',
        'CaisseMovementTable.vue',
        'CaisseDocumentPicker.vue',
        'CaisseValidationQueue.vue',
        'CaisseMovementDrawer.vue',
        'CaisseEditModal.vue',
    ];

    foreach ($composants as $composant) {
        $source = caisseSource('resources/js/components/caisse/'.$composant);
        expect($source)
            ->toStartWith('<template>')
            ->toContain('<script setup lang="ts">')
            ->not->toContain('console.log(');
    }

    $composables = caisseSource('resources/js/composables/useCaisseWorkspace.ts')
        .caisseSource('resources/js/composables/useCaisseOperation.ts');

    expect($composables)
        ->toContain("getJson<Record<string, any>>('/api/caisse/contexte')")
        ->toContain("getJson<ReponseMouvements>('/api/caisse/mouvements'")
        ->toContain("axiosInstance.get('/mouvements-caisse'")
        ->toContain("getJson<Record<string, any>>('/mouvements-caisse/statistiques'")
        ->toContain('axiosInstance.post(`/mouvements-caisse/${type}`')
        ->toContain('axiosInstance.post(`/mouvements-caisse/${mouvementId}/valider`')
        ->toContain('axiosInstance.put(`/mouvements-caisse/${mouvementId}`')
        ->toContain('const PAR_PAGE = 10')
        ->toContain('paginationMouvements')
        ->toContain('paginationValidation')
        ->toContain('requetesEnCours')
        ->toContain('caisse.workspace.selection')
        ->toContain('caisse.brouillon.')
        ->toContain('soldeProjete')
        ->toContain('doublonDocument')
        ->toContain('deciderGroupe')
        ->not->toContain('console.log(');
});

it('filters movements by amount and paginates both caisse lists on ten rows', function () {
    $filtres = caisseSource('resources/js/components/caisse/CaisseFilterBar.vue');
    $tableau = caisseSource('resources/js/components/caisse/CaisseMovementTable.vue');
    $validation = caisseSource('resources/js/components/caisse/CaisseValidationQueue.vue');
    $panneau = caisseSource('resources/js/pages/Caisse/panels/MouvementsPanel.vue');

    expect($filtres)
        ->toContain('montant_min')
        ->toContain('montant_max')
        ->toContain('erreurMontants')
        ->toContain('type="number"');

    expect($tableau)
        ->toContain('PaginationSimple')
        ->toContain('label="mouvement(s)"')
        ->toContain('update:page')
        ->not->toContain('Afficher plus de mouvements');

    expect($validation)
        ->toContain('PaginationSimple')
        ->toContain('@change')
        ->toContain('pagination');

    expect($panneau)
        ->toContain('espace.chargerMouvements(paramsServeur(), page)')
        ->toContain('montant_min')
        ->toContain('montant_max')
        ->not->toContain('chargerStatistiques');
});

it('keeps the three menu entries as thin compatibility wrappers', function () {
    $wrappers = [
        'SaisieEncaissement.vue' => 'encaissement',
        'SaisieDecaissement.vue' => 'decaissement',
        'GestionMouvementsCaisse.vue' => 'mouvements',
    ];

    foreach ($wrappers as $fichier => $onglet) {
        $source = caisseSource('resources/js/components/viewsExSafe/'.$fichier);

        expect($source)
            ->toStartWith('<template>')
            ->toContain("import Workspace from '@/pages/Caisse/Workspace.vue';")
            ->toContain('onglet-initial="'.$onglet.'"')
            ->toContain(':compact="true"')
            ->not->toContain('axiosInstance')
            ->not->toContain('FormSection')
            ->not->toContain('console.log(');
    }
});

it('exposes the new caisse routes and context endpoint', function () {
    $routes = caisseSource('routes/exsafe.php');

    expect($routes)
        ->toContain("Route::get('/contexte'")
        ->toContain("'api.caisse.contexte'")
        ->toContain("Route::get('/mouvements'")
        ->toContain("'api.caisse.mouvements'")
        ->toContain("Inertia::render('Caisse/Workspace'")
        ->toContain("'ongletInitial' => 'synthese'")
        ->toContain("'caisse.workspace'")
        ->toContain("'caisse.workspace.onglet'");
});
