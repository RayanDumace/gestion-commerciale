<?php

it('keeps one commercial document entry per document type instead of duplicate action and display views', function (): void {
    $menu = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Accueil.vue');

    expect($menu)->not->toBeFalse();

    $start = strpos($menu, "label: 'Ventes'");
    $end = strpos($menu, "label: 'Location'", (int) $start);

    expect($start)->not->toBeFalse()
        ->and($end)->not->toBeFalse();

    $ventes = substr($menu, (int) $start, (int) $end - (int) $start);

    expect($ventes)
        ->toContain("label: 'Suivi & actions'")
        ->toContain("'Afficher Facture'")
        ->toContain("'Afficher Proforma'")
        ->toContain("'Afficher Avoir'")
        ->toContain("'Afficher Bon de commande'")
        ->not->toContain('Action Facture')
        ->not->toContain('Action Proforma')
        ->not->toContain('Action Avoir')
        ->not->toContain('Action Bon de commande');
});
