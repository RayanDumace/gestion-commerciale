<?php

test('le bordereau utilise les vrais conditionnements pour les lignes et le total', function (): void {
    $composant = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($composant)
        ->toContain('const libelleUniteLigne = (ligne) => {')
        ->toContain("const unite = String(ligne?.unite || '').trim();")
        ->toContain('{{ libelleUniteLigne(ligne) }}')
        ->toContain('Stock : {{ displayNumber(ligne.stock_disponible) }} {{ libelleUniteLigne(ligne) }}')
        ->toContain('libelleUnitePack(formBordereau.lignes || [])')
        ->toContain('libelleUniteBase(formBordereau.lignes || [])')
        ->toContain('sous_conditionnement_libelle')
        ->not->toContain("{{ (ligne.type_unite || 'pack') === 'pack' ? ligne.conditionnement || 'Pack' : 'Pièce' }}")
        ->not->toContain("Stock : {{ displayNumber(ligne.stock_disponible) }}\n                                            {{\n                                                (ligne.type_unite || 'pack') === 'pack'\n                                                    ? conditionnementArticle(ligne.article || ligne).conditionnement\n                                                    : 'pièce(s)'\n                                            }}")
        ->not->toContain('return `${packs.toFixed(0)} pack${packs > 1 ? \'s\' : \'\'} + ${pieces.toFixed(0)} pièce${pieces > 1 ? \'s\' : \'\'}`;');
});

test('le bordereau compare le stock numeriquement et affiche le stock conditionne', function (): void {
    $composant = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($composant)
        ->toContain('const nombreStock = (valeur) => {')
        ->toContain('const quantiteDepasseStock = (ligne) => {')
        ->toContain('const libelleStockConditionne = (ligne) => {')
        ->toContain('quantiteDepasseStock(ligne)')
        ->toContain('Stock : {{ libelleStockConditionne(ligne) }}')
        ->toContain('(total : ${displayNumber(stock)} ${libelleBase})')
        ->not->toContain('ligne.quantite > (ligne.stock_disponible || 0)')
        ->not->toContain('ligne.quantite > ligne.stock_disponible ?');
});
