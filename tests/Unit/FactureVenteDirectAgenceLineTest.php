<?php

test('le bloc agence est aligné sur une seule ligne', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    $start = strpos($component, '<FormSection title="Agence & disponibilité"');
    $end = strpos($component, '<FormSection title="Articles à facturer"', $start);
    $bloc = substr($component, $start, $end - $start);

    expect($start)
        ->toBeGreaterThan(-1)
        ->and($bloc)
        ->toContain('<div class="flex flex-wrap items-center gap-2">')
        ->toContain('Rechercher dans d’autres agences')
        ->toContain('Sélectionner une agence <span class="text-rose-500">*</span>')
        ->toContain('Agence :')
        ->toContain("{{ agenceVendeurNom || 'Chargement…' }}")
        ->toContain('v-if="agenceManuelleSelectionnee"')
        ->toContain('Changer')
        ->toContain('min-w-[220px] flex-1 items-center')
        ->not->toContain('rounded-xl border border-slate-200 bg-slate-50/60 p-2')
        ->not->toContain('mt-2 flex items-center justify-between gap-3 rounded-xl border border-indigo-200');

    expect(strpos($bloc, 'Rechercher dans d’autres agences'))
        ->toBeLessThan(strpos($bloc, 'Sélectionner une agence'))
        ->and(strpos($bloc, 'Sélectionner une agence'))
        ->toBeLessThan(strpos($bloc, 'v-if="agenceManuelleSelectionnee"'))
        ->and(strpos($bloc, 'v-if="agenceManuelleSelectionnee"'))
        ->toBeLessThan(strpos($bloc, 'Changer'));
});
