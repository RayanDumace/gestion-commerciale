<?php

test('la sauvegarde propose une recherche fixe et accessible', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Sauvegarde.vue');

    expect($component)
        ->toContain("const searchQuery = ref('')")
        ->toContain('const filteredGroups = computed')
        ->toContain('placeholder="Rechercher des données (factures, clients, stock…)"')
        ->toContain('aria-label="Rechercher des données à sauvegarder"')
        ->toContain('v-model="searchQuery"')
        ->toContain('v-for="group in filteredGroups"')
        ->toContain('v-for="item in group.items"')
        ->toContain('@click="clearSearch"')
        ->toContain('Aucun résultat pour');
});

test('la page de sauvegarde ne montre aucune information technique', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Sauvegarde.vue');

    expect($component)
        ->not->toContain('Pilote')
        ->not->toContain('UUID')
        ->not->toContain('JSON (UUID autoritaires)')
        ->not->toContain('Les tables système')
        ->not->toContain('metadata.driver')
        ->not->toContain('v-for="table in')
        ->not->toContain('ligne_factures');
});

test('les données sont regroupées par domaine avec des libellés lisibles', function () {
    $lib = file_get_contents(dirname(__DIR__, 2).'/resources/js/lib/backupModules.ts');

    expect($lib)
        ->toContain('BACKUP_GROUPS')
        ->toContain('buildBackupGroups')
        ->toContain('formatBackupTableLabel')
        ->toContain("label: 'Ventes & facturation'")
        ->toContain("label: 'Clients & partenaires'")
        ->toContain("label: 'Articles & stock'")
        ->toContain("label: 'Comptabilité & trésorerie'")
        ->toContain("label: 'Utilisateurs & accès'")
        ->toContain("label: 'Autres données'")
        ->toContain("ligne_factures: 'Lignes de factures'")
        ->toContain("factures: 'Factures'");
});

test('la sélection globale respecte le filtre de recherche', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Sauvegarde.vue');

    expect($component)
        ->toContain('filteredItems.value.every((item) => selectedTables.value.includes(item.name))')
        ->toContain('const visibleNames = new Set(filteredItems.value.map((item) => item.name));')
        ->toContain('const names = group.items.map((item) => item.name);')
        ->toContain('[...new Set([...selectedTables.value, ...visibleNames])]');
});

test('la sauvegarde permet de choisir le format JSON ou CSV', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Sauvegarde.vue');

    expect($component)
        ->toContain("const selectedFormat = ref<BackupFormat>('json')")
        ->toContain("value: 'json'")
        ->toContain("value: 'csv'")
        ->toContain('Format d’export')
        ->toContain('format: selectedFormat.value')
        ->toContain('Télécharger en ${selectedFormat.toUpperCase()}');
});
