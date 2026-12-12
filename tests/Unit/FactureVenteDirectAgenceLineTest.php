<?php

test('le bloc agence est dans le même modal que les informations client', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    $marker = 'title="Agence & disponibilité"';
    $pos = strpos($component, $marker);
    $start = strrpos(substr($component, 0, (int) $pos), '<FormSection');
    $end = strpos($component, '</FormSection>', (int) $start);
    $bloc = substr($component, (int) $start, (int) $end - (int) $start);

    expect($component)
        ->toContain('title="Agence & disponibilité"')
        ->toContain("ouvrirModal('client-agence')")
        ->toContain("{{ informationsClientRemplies || agenceRenseignee ? 'Modifier' : 'Définir' }}")
        ->toContain('Rechercher dans d’autres agences')
        ->toContain('Sélectionner une agence <span class="text-rose-500">*</span>')
        ->toContain('Agence :')
        ->toContain("{{ agenceVendeurNom || 'Chargement…' }}")
        ->toContain('v-if="agenceManuelleSelectionnee"')
        ->toContain('Changer')
        ->toContain('agenceManuelleSelectionnee.libelle || agenceManuelleSelectionnee.nom')
        ->toContain('agenceNom');

    expect($bloc)->not->toContain('rounded-xl border border-slate-200 bg-slate-50/60 p-2');
});
