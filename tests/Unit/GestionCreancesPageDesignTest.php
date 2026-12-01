<?php

function sourcePageGestionCreances(): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/GestionCreances.vue');

    expect($source)->not->toBeFalse();

    return $source;
}

test('la page des créances adopte un en-tête héro avec actions rapides', function (): void {
    $source = sourcePageGestionCreances();

    expect($source)
        ->toContain('from-indigo-600 via-violet-600 to-fuchsia-600')
        ->toContain('Suivi financier')
        ->toContain('<ChartColumn class="h-6 w-6" />')
        ->toContain('@click="rechargerDonnees"')
        ->toContain('@click="exporterDonnees"')
        ->toContain('<RefreshCw class="h-4 w-4" />')
        ->toContain('<Download class="h-4 w-4" />')
        ->toContain('text-indigo-700 shadow-lg shadow-indigo-950/20');
});

test('les indicateurs clés utilisent des cartes KPI avec accents colorés', function (): void {
    $source = sourcePageGestionCreances();

    expect($source)
        ->toContain('Total créances')
        ->toContain('À venir (7j)')
        ->toContain('En retard')
        ->toContain('Recouvrement')
        ->toContain('from-indigo-500 to-violet-500')
        ->toContain('from-emerald-500 to-teal-500')
        ->toContain('from-amber-500 to-orange-500')
        ->toContain('from-rose-500 to-pink-500')
        ->toContain('{{ formatMontant(statistiques.total_echeances) }}')
        ->toContain('{{ formatMontant(statistiques.a_venir_7j) }}');
});

test('les alertes créances sont présentées dans un panneau dédié', function (): void {
    $source = sourcePageGestionCreances();

    expect($source)
        ->toContain('Alertes créances')
        ->toContain('Échéances à surveiller')
        ->toContain('@click="actualiserAlertes"')
        ->toContain('@click="voirDetailsAlerte(alerte)"')
        ->toContain('@click="enregistrerPaiement(alerte)"')
        ->toContain('v-for="alerte in alertes"');
});

test('les onglets sont rendus sous forme de navigation segmentée', function (): void {
    $source = sourcePageGestionCreances();

    expect($source)
        ->toContain('aria-label="Tabs"')
        ->toContain('ongletActif === \'echeances\'')
        ->toContain('ongletActif === \'clients\'')
        ->toContain('ongletActif === \'paiements\'')
        ->toContain('ongletActif === \'recouvrement\'')
        ->toContain('ongletActif === \'soldees\'')
        ->toContain('bg-indigo-600 text-white shadow-sm shadow-indigo-600/30')
        ->toContain('<Users class="h-4 w-4" /> Clients');
});

test('les classes de champs et boutons sont réellement appliquées dans un bloc scoped', function (): void {
    $source = sourcePageGestionCreances();

    expect($source)
        ->not->toContain('<style module>')
        ->toContain("@reference '../../../css/app.css';")
        ->toContain('.input-modern {')
        ->toContain('.btn-primary-modern {')
        ->toContain('.btn-secondary-modern {')
        ->toContain('rounded-xl border border-slate-200 bg-white px-3.5 py-2.5')
        ->toContain('class="input-modern"');
});

test('la page conserve les filtres, la pagination et les états vides', function (): void {
    $source = sourcePageGestionCreances();

    expect($source)
        ->toContain('🧾 Type de créance')
        ->toContain('Filtres Échéances')
        ->toContain('Filtres Clients')
        ->toContain('Filtres Paiements')
        ->toContain('Filtres Recouvrement')
        ->toContain('Filtres Créances Soldées')
        ->toContain('PaginationSimple')
        ->toContain('Aucune échéance')
        ->toContain('Aucun paiement')
        ->toContain('Aucune créance en recouvrement')
        ->toContain('Aucune créance soldée');
});
