<?php

test('le détail du bon de commande affiche l unité réelle de la ligne sans pluriel automatique', function (): void {
    $composant = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    expect($composant)
        ->toContain("const unite = String(ligne?.unite || '').trim();")
        ->toContain('if (unite) return unite;')
        ->toContain("conditionnement.sousConditionnement?.libelle || conditionnement.libelle || 'pièce'")
        ->toContain('{{ getUniteAffichage(ligne) }}')
        ->not->toContain("{{ getUniteAffichage(ligne) }}{{ parseFloat(ligne.quantite) > 1 ? 's' : '' }}");
});

test('le détail du bon de commande affiche le prix unitaire facture sans tva ni precompte par ligne', function (): void {
    $composant = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    expect($composant)
        ->toContain('Prix unitaire')
        ->toContain('prixUnitaireTtcLigne(ligne, bcSelectionne)')
        ->toContain('totalTtcLigne(ligne, bcSelectionne)')
        ->toContain('const totalTtcLigne = (ligne, bc) => {')
        ->not->toContain('<th class="pb-2 text-right text-sm font-semibold text-gray-700">Prix HT</th>')
        ->not->toContain('v-if="(bcSelectionne.tva || 0) > 0" class="pb-2 text-center text-sm font-semibold text-gray-700">TVA')
        ->not->toContain('v-if="(bcSelectionne.precompte || 0) > 0" class="pb-2 text-center text-sm font-semibold text-gray-700"')
        ->not->toContain('{{ formatMontant(ligne.prix_vente_ht) }}</td>');
});

test('les pdf bon de commande affichent le prix unitaire facture sans tva ni precompte par ligne', function (): void {
    $detail = file_get_contents(dirname(__DIR__, 2).'/resources/views/pdf/bon-commande-detail.blade.php');
    $simple = file_get_contents(dirname(__DIR__, 2).'/resources/views/pdf/bon-commande.blade.php');

    expect($detail)
        ->toContain('Prix unitaire')
        ->toContain('$prixUnitaireTTC = $quantite > 0 ? $totalTTC / $quantite : 0;')
        ->toContain("number_format(\$prixUnitaireTTC, 0, ',', ' ')")
        ->not->toContain('Prix HT')
        ->not->toContain('TVA %')
        ->not->toContain('Précompte %');

    expect($simple)
        ->toContain('Prix unitaire')
        ->toContain('$prixUnitaireTTC = $quantite > 0 ? $ligneTTC / $quantite : 0;')
        ->not->toContain('Prix HT')
        ->not->toContain('TVA %');
});
