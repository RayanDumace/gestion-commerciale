<?php

test('commercials view uses a modern consolidated header and kpi layout', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('Gestion des Commerciaux')
        ->toContain('bg-gradient-to-br from-slate-50 via-white to-indigo-50/60')
        ->toContain('v-for="kpi in kpis"')
        ->toContain('const kpis = computed(() => [')
        ->toContain('icon: UsersRound')
        ->toContain('Nouveau commercial');
});

test('commercials view provides search, status filters and sortable columns', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('v-model="filtres.recherche"')
        ->toContain('v-model="filtres.statut"')
        ->toContain('const commerciauxFiltres = computed(() =>')
        ->toContain('const filtresActifs = computed(() =>')
        ->toContain('@click="reinitialiserFiltres"')
        ->toContain('function trierPar(colonne)')
        ->toContain('function iconTri(colonne)')
        ->toContain("tri.value = { colonne, direction: 'asc' }");
});

test('commercials view groups row actions into a teleported menu', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('toggleActionsMenu(commercial.id, $event)')
        ->toContain("aria-label=\"Plus d'actions\"")
        ->toContain('const commercialActionsOuvert = computed(() =>')
        ->toContain('function toggleActionsMenu(id, event)')
        ->toContain('fixed inset-0 z-[2000]')
        ->toContain('fixed z-[2010]')
        ->toContain('Rapport de performance')
        ->toContain('Calculer les commissions')
        ->toContain('Réinitialiser le mot de passe');
});

test('commercials view handles loading and empty states', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('v-if="isLoading"')
        ->toContain('animate-pulse')
        ->toContain('v-else-if="commerciauxFiltres.length === 0"')
        ->toContain('Aucun commercial trouvé')
        ->toContain('isLoading.value = true')
        ->toContain('isLoading.value = false');
});

test('commercials view keeps all existing business actions', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('exporter(format.code)')
        ->toContain('ouvrirRapportCommissions')
        ->toContain('ouvrirClassementPerformance')
        ->toContain('ouvrirStatistiquesAvancees')
        ->toContain('voirRapportPerformance')
        ->toContain('calculerCommissions')
        ->toContain('toggleStatut')
        ->toContain('supprimerCommercial')
        ->toContain('PasswordResetModal');
});

test('commercials view exposes performance filters and live calculated metrics', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('v-model="filtres.periode"')
        ->toContain('v-model="filtres.palier"')
        ->toContain('v-model="filtres.tri"')
        ->toContain('const palierOptions = [')
        ->toContain('const triPerformanceOptions = [')
        ->toContain('const paramsPeriode = () =>')
        ->toContain('const chargerPerformances = async () =>')
        ->toContain('/commerciaux/performances')
        ->toContain('const realisationCommercial = (commercial) =>')
        ->toContain('const caCommercial = (commercial) =>')
        ->toContain('const objectifCommercial = (commercial) =>')
        ->toContain('const aUnObjectif = (commercial) =>')
        ->toContain('objectif_defini');
});

test('commercials view shows an undefined objective instead of a misleading 0%', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('sans_objectif')
        ->toContain('Objectif non défini')
        ->toContain('realisationGlobale.value === null ?')
        ->toContain('Définissez un objectif mensuel')
        ->toContain('<template v-else>—</template>');
});

test('commercials view renames the edit modal around performance', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('Modifier la fiche commerciale')
        ->toContain('Identité, objectifs et paramètres de commission.');
});

test('commercials report displays sales, payments and eligible invoices', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Commerciaux.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('Suivi financier des factures')
        ->toContain('performanceData.statistiques.factures_soldees')
        ->toContain('performanceData.statistiques.avance')
        ->toContain('performanceData.statistiques.acompte')
        ->toContain('performanceData.statistiques.encaisse')
        ->toContain('performanceData.statistiques.en_creance')
        ->toContain('Factures prises en compte')
        ->toContain('performanceData.factures')
        ->toContain('facture.source_label');
});
