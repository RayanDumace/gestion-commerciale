<?php

test('les informations client forment deux lignes avec les libellés en ligne', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    $start = strpos($component, '<FormSection title="Informations client"');
    $end = strpos($component, '<FormSection title="Agence & disponibilité"', $start);
    $bloc = substr($component, $start, $end - $start);

    $premiereLigneDebut = strpos($bloc, '<div class="flex flex-wrap items-center gap-2">');
    $deuxiemeLigneDebut = strpos($bloc, '<div class="mt-2 flex flex-wrap items-center gap-2">');

    expect($start)
        ->toBeGreaterThan(-1)
        ->and($deuxiemeLigneDebut)
        ->toBeGreaterThan($premiereLigneDebut);

    $premiereLigne = substr($bloc, $premiereLigneDebut, $deuxiemeLigneDebut - $premiereLigneDebut);
    $deuxiemeLigne = substr($bloc, $deuxiemeLigneDebut);

    expect($premiereLigne)
        ->toContain('Type de client')
        ->toContain('Client enregistré')
        ->toContain('Client comptoir')
        ->toContain('Détails du client comptoir')
        ->toContain('Ex : Jean Dupont — Tél. +237 690 123 456 — Douala, Bépanda')
        ->toContain('Rechercher un client…')
        ->toContain('{{ clientSelectionne.nom }}')
        ->toContain('Changer')
        ->toContain('min-w-[240px] flex-1 flex-wrap items-center gap-2');

    expect($deuxiemeLigne)
        ->toContain('Commercial')
        ->toContain('Rechercher un commercial…')
        ->toContain('Acheteur <span class="text-rose-500">*</span>')
        ->toContain('Nom complet du client')
        ->toContain('min-w-[220px] flex-1 items-center gap-2')
        ->toContain('min-w-[240px] flex-1 items-center gap-2')
        ->not->toContain('Précisions complémentaires')
        ->not->toContain('Ex : Contactez Mme Marie au +237 690 111 222 pour la livraison à Bépanda');

    expect(strpos($deuxiemeLigne, 'Commercial'))
        ->toBeLessThan(strpos($deuxiemeLigne, 'Rechercher un commercial…'))
        ->and(strpos($deuxiemeLigne, 'Acheteur'))
        ->toBeLessThan(strpos($deuxiemeLigne, 'Nom complet du client'));
});
