<?php

it('keeps enough space for action menus when document lists are short', function () {
    $projectRoot = dirname(__DIR__, 2);
    $menuComponent = file_get_contents($projectRoot.'/resources/js/components/ui/DocumentActionsMenu.vue');

    expect($menuComponent)
        ->toContain('<details ref="menu"')
        ->toContain('<Teleport to="body">')
        ->toContain('class="menu-panel fixed z-[1100]')
        ->toContain("position: 'fixed'")
        ->toContain('!panel.value?.contains(target)');

    $documentLists = [
        'ConsultBonCommande.vue' => 'bonsCommande',
        'ConsultFacture.vue' => 'factures',
        'ConsultProforma.vue' => 'proformas',
        'ConsultAvoir.vue' => 'avoirs',
        'ConversionBLFacture.vue' => 'conversions',
    ];

    foreach ($documentLists as $component => $collection) {
        $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/'.$component);

        expect($source)->toContain("'min-h-96': {$collection}.length > 0 && {$collection}.length <= 3");
    }

    $deliveriesSource = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($deliveriesSource)
        ->toContain("'min-h-96': bordereaux.length > 0 && bordereaux.length <= 3")
        ->toContain("'min-h-96': livraisons.length > 0 && livraisons.length <= 3");
});

it('groups article and family actions in vertical ellipsis menus', function () {
    $projectRoot = dirname(__DIR__, 2);
    $articleSource = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/ListeArticle.vue');
    $familySource = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/CategoriesArticlesForm.vue');

    expect($articleSource)
        ->toContain('class="article-actions-menu group relative inline-block text-left"')
        ->toContain('<EllipsisVertical class="h-5 w-5"')
        ->toContain('showDetails(article)')
        ->toContain('editArticle(article)')
        ->toContain('confirmDelete(article.id)');

    expect($familySource)
        ->toContain('class="category-actions-menu group relative inline-block text-left"')
        ->toContain('<EllipsisVertical class="h-5 w-5"')
        ->toContain('voirDetailsCategorie(categorie)')
        ->toContain('editerCategorie(categorie)')
        ->toContain('supprimerCategorie(categorie)');
});
