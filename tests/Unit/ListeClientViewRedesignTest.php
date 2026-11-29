<?php

test('clients view uses a modern consolidated header and kpi layout', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ListeClient.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('Gestion des Clients')
        ->toContain('Gérez vos clients et leurs informations comptables')
        ->toContain('const pageTitle = computed')
        ->toContain('const modeIcon = computed')
        ->toContain('v-for="kpi in kpis"')
        ->toContain('const kpis = computed(() => [')
        ->toContain('icon: UsersRound')
        ->toContain('Nouveau client');
});

test('clients view loads only one page of ten clients from the server', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ListeClient.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain("axiosInstance.get('/clients', { params })")
        ->toContain('paginate: 1')
        ->toContain('per_page: 10')
        ->toContain('const chargerClients = async () =>')
        ->toContain('shallowRef([])')
        ->toContain('const compteurs = ref(')
        ->toContain('const pagesVisibles = computed')
        ->toContain('function allerPage(page)')
        ->toContain('Pagination des clients')
        ->toContain('axiosInstance.get(`/clients/${client.id}`)')
        ->toContain('const chargerDonneesAuBesoin = async () =>')
        ->toContain('const donneesFormulaireChargees = ref(false)');
});

test('clients view provides search, advanced filters and sortable columns', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ListeClient.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('v-model="filtres.nom"')
        ->toContain('v-model="filtres.categorie"')
        ->toContain('const filtresActifs = computed')
        ->toContain('const nombreFiltresActifs = computed')
        ->toContain('@click="reinitialiserFiltres"')
        ->toContain('function trierPar(colonne)')
        ->toContain('function iconTri(colonne)')
        ->toContain('const planifierChargement = () =>')
        ->toContain('setTimeout(() => {');
});

test('clients view keeps row actions accessible on small screens and on scroll', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ListeClient.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('hidden overflow-x-auto lg:block')
        ->toContain('sm:grid-cols-2 lg:hidden')
        ->toContain('Cartes mobiles')
        ->toContain('sticky right-0 z-10')
        ->toContain('toggleActionsMenu(client.id, $event)')
        ->toContain("aria-label=\"Plus d'actions\"")
        ->toContain('const clientActionsOuvert = computed')
        ->toContain('function positionActionsMenu()')
        ->toContain('function synchroniserMenuActions()')
        ->toContain("window.addEventListener('scroll', synchroniserMenuActions, true)")
        ->toContain('fixed inset-0 z-[2000]')
        ->toContain('fixed z-[2010]')
        ->toContain('voirDetails(clientActionsOuvert)')
        ->toContain('ouvrirEdition(clientActionsOuvert)')
        ->toContain('supprimerClient(clientActionsOuvert.id)');
});

test('clients view handles loading and empty states', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ListeClient.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('v-if="isLoading"')
        ->toContain('animate-pulse')
        ->toContain('v-else-if="clientsVisibles.length === 0"')
        ->toContain('Aucun client trouvé')
        ->toContain('isLoading.value = true')
        ->toContain('isLoading.value = false')
        ->toContain('Chargement de la fiche complète...');
});

test('clients view keeps modes, fiscal rules and existing business actions', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ListeClient.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain("axiosInstance.get('/clients/form-data')")
        ->toContain("axiosInstance.get('/comptabilite/regles')")
        ->toContain("axiosInstance.post('/clients', donnees)")
        ->toContain('axiosInstance.put(')
        ->toContain('axiosInstance.delete(')
        ->toContain('exporter(format.code)')
        ->toContain('/export/clients.${format}')
        ->toContain('imprimerDetails')
        ->toContain('/api/clients/${client.id}/pdf')
        ->toContain('const gererCategorie = () =>')
        ->toContain('const genererCodeComplet = () =>')
        ->toContain("codeComplet += '1'")
        ->toContain("codeComplet += '2'")
        ->toContain("codeComplet += '3'")
        ->toContain("codeComplet += '4'")
        ->toContain('Le taux de TVA est obligatoire pour les clients taxables et autres')
        ->toContain('handleAfficherTousChange')
        ->toContain('useDataRefresh')
        ->toContain('isConsultationMode')
        ->toContain('isActionMode')
        ->toContain('isCreateMode');
});
