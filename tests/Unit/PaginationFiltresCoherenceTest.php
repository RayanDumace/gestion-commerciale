<?php

$cheminComposants = __DIR__.'/../../resources/js/components';

$lireComposant = static function (string $chemin) use ($cheminComposants): string {
    return (string) file_get_contents($cheminComposants.'/'.$chemin);
};

test('les watchers de filtres reviennent toujours en page 1', function () use ($lireComposant): void {
    $attendus = [
        'viewsExSafe/ConsultBonCommande.vue' => "pagination.current_page = 1;\n            chargerDonnees();",
        'viewsExSafe/ConsultFacture.vue' => "pagination.current_page = 1;\n        fetchFactures();",
        'viewsExSafe/ConsultProforma.vue' => "pagination.current_page = 1;\n        chargerProformas();",
        'viewsExSafe/ConsultAvoir.vue' => "pagination.current_page = 1;\n        chargerAvoirs();",
    ];

    foreach ($attendus as $fichier => $extrait) {
        expect($lireComposant($fichier))->toContain($extrait);
    }
});

test('les listes ignorent les reponses obsoletees apres un changement de filtre', function () use ($lireComposant): void {
    $fichiers = [
        'viewsExSafe/ConsultBonCommande.vue',
        'viewsExSafe/ConsultFacture.vue',
        'viewsExSafe/ConsultProforma.vue',
        'viewsExSafe/ConsultAvoir.vue',
        'viewsExSafe/LocationManager.vue',
        'viewsExSafe/Transporteur.vue',
        'viewsExSafe/Agence.vue',
        'viewsExSafe/Banque.vue',
        'viewsExSafe/CompteTresorerie.vue',
        'viewsExSafe/ConversionBLFacture.vue',
        'viewsExSafe/FactureAvoir.vue',
    ];

    foreach ($fichiers as $fichier) {
        $contenu = $lireComposant($fichier);

        expect($contenu)
            ->toMatch('/\w*requete\w*\s*=\s*\+\+/i')
            ->toMatch('/\w*requete\w*\s*!==\s*\w*requete\w*/i');
    }
});

test('le total du filtre reste visible quand la recherche ne donne aucun resultat', function () use ($lireComposant): void {
    $fichiers = [
        'viewsExSafe/ConsultBonCommande.vue',
        'viewsExSafe/ConsultFacture.vue',
        'viewsExSafe/ListeMouvementsEntreeSortieStock.vue',
        'viewsExSafe/Villes.vue',
        'viewsExSafe/LocationManager.vue',
    ];

    foreach ($fichiers as $fichier) {
        expect($lireComposant($fichier))
            ->toContain('v-if="pagination.total > 0"')
            ->toContain('pagination.total');
    }

    expect($lireComposant('ui/PaginationSimple.vue'))
        ->toContain('v-if="pagination"')
        ->toContain('v-if="pagination.total > 0"')
        ->toContain("return 'Aucun résultat';");
});

test('les autres listes filtrees reinitialisent deja la page', function () use ($lireComposant): void {
    expect($lireComposant('viewsExSafe/GestionCreances.vue'))
        ->toContain('reinitialiserPage(onglet);')
        ->and($lireComposant('viewsExSafe/ListeMouvementsEntreeSortieStock.vue'))
        ->toContain('debounceSearch()')
        ->and($lireComposant('viewsExSafe/Villes.vue'))
        ->toContain('loadVilles(1)');
});

test('la pagination des agences est envoyee au serveur a chaque chargement', function () use ($lireComposant): void {
    expect($lireComposant('viewsExSafe/Agence.vue'))
        ->toContain("params.append('page', String(pageAgences.value));")
        ->toContain('pageAgences.value = page;')
        ->toContain('pageAgences.value--;')
        ->toContain('pageAgences.value++;')
        ->toContain('pageAgences.value = 1;');
});

test('les productions mp lisent la pagination renvoyee a la racine', function () use ($lireComposant): void {
    expect($lireComposant('viewsExSafe/ProductionsMP.vue'))
        ->toContain('response.data.current_page !== undefined ? response.data : null')
        ->not->toContain('response.data.meta || null');
});

test('la consultation proforma des pages ignore les reponses obsoletees', function (): void {
    $contenu = (string) file_get_contents(__DIR__.'/../../resources/js/pages/viewsExSafe/ConsultProforma.vue');

    expect($contenu)
        ->toContain('let derniereRequeteProformas = 0;')
        ->toContain('const identifiantRequete = ++derniereRequeteProformas;')
        ->toContain('if (identifiantRequete !== derniereRequeteProformas) {');
});

test('les filtres des logs de activite reviennent toujours en page 1', function (): void {
    $contenu = (string) file_get_contents(__DIR__.'/../../resources/js/pages/LogsActivite.vue');

    expect($contenu)
        ->toContain('loadLogsFromFirstPage() {')
        ->toContain('@change="loadLogsFromFirstPage"')
        ->not->toContain('@change="loadLogs"');
});

test('les filtres des avoirs ne declenchent pas de recherche en double', function () use ($lireComposant): void {
    expect($lireComposant('viewsExSafe/ConsultAvoir.vue'))
        ->not->toContain('@input="rechercherAvoirs"')
        ->not->toContain('@change="rechercherAvoirs"')
        ->toContain('if (identifiantRequete !== derniereRequeteAvoirs) {');
});

test('le suivi des articles remet la page a 1 uniquement au changement de critere', function () use ($lireComposant): void {
    expect($lireComposant('viewsExSafe/SuiviDesArticles.vue'))
        ->toContain('filters.value.agency_id,')
        ->toContain('filters.value.page = 1;');
});
