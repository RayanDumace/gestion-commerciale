<?php

test('l import proforma dans le bon de commande conserve les prix et totaux reels', function (): void {
    $composant = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/BonCommande.vue');

    expect($composant)
        ->toContain('const prixTtc = quantite > 0 && totalTtcLigne > 0 ? totalTtcLigne / quantite : prixHt * coefficientTaxes;')
        ->toContain('prix_vente_ht: facturationTTC.value ? prixTtc : prixHt,')
        ->toContain('total_ligne_ht: totalHtLigne,')
        ->toContain('total_ligne_ttc: totalTtcLigne,')
        ->toContain('form.value.articles.forEach((ligne) => calculerLigne(ligne));')
        ->not->toContain('total_ligne_ht: (ligne.quantite || 0) * (ligne.prix_vente_ht || 0),');
});
