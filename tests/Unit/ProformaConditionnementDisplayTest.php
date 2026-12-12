<?php

it('affiche l unite enregistree en priorite dans la consultation et le pdf du proforma', function (): void {
    $consultation = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultProforma.vue');
    $pdf = file_get_contents(dirname(__DIR__, 2).'/resources/views/pdf/proforma-detail.blade.php');

    expect($consultation)->toContain('ligne.unite ||')
        ->and($pdf)->toContain("trim((string) (\$ligne->unite ?? ''))")
        ->and($pdf)->toContain('DocumentUnitFormatter::unitePourQuantite($ligne');
});

it('recharge le multiplicateur proforma sans le remplacer par zero', function (): void {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($component)
        ->not->toContain("article.multiplicateur || (article.prix_pour === 'piece' ? 1 : 0)")
        ->toContain('const multiplicateurLigne = Number(article.multiplicateur);')
        ->toContain("typeUnite === 'pack'")
        ->toContain('function aPackDistinct(ligne)');
});

it('decompose le stock du proforma en conditionnement et sous conditionnement', function (): void {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($component)
        ->toContain('function libelleStockConditionne(ligne)')
        ->toContain('Stock : {{ libelleStockConditionne(ligne) }}')
        ->toContain('const sousPacks = Math.floor(reste / multiplicateurSous);')
        ->toContain('(total : ${displayNumber(total)} ${libelleBase})')
        ->not->toContain('libelleConditionnementComplet');
});

it('compare le stock proforma numeriquement pour eviter les faux depassements', function (): void {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($component)
        ->toContain('function nombreStock(valeur)')
        ->toContain('function quantiteDepasseStock(ligne)')
        ->toContain('const stock = nombreStock(ligne?.stock_actuel);')
        ->toContain('quantiteDepasseStock(ligne)')
        ->not->toContain('ligne.quantite > ligne.stock_actuel');
});

it('affiche le prix unitaire facture dans le pdf proforma sans colonne tva', function (): void {
    $pdf = file_get_contents(dirname(__DIR__, 2).'/resources/views/pdf/proforma-detail.blade.php');

    expect($pdf)
        ->toContain('Prix unitaire')
        ->toContain('$prixUnitaireTtc = (float) $quantite > 0 ? $totalLigneTtc / (float) $quantite : 0;')
        ->toContain('{{ number_format($prixUnitaireTtc, 0, \',\', \' \') }} FCFA')
        ->not->toContain('TVA %')
        ->not->toContain('$ligne->prix_vente_ht ?? 0');
});
