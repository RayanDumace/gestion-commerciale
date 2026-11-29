<?php

function stockComponentSource(string $component): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/'.$component);

    expect($source)->not->toBeFalse();

    return $source;
}

it('shows stock entry and exit summaries only when filters are active', function () {
    $entrees = stockComponentSource('EntreeStock.vue');
    $sorties = stockComponentSource('SortieStock.vue');

    expect($entrees)
        ->toContain('v-if="hasActiveFilters"')
        ->toContain('Bons d’entrée')
        ->toContain('ligne(s)')
        ->toContain('article(s)')
        ->toContain('Quantité totale')
        ->toContain('En attente')
        ->toContain('Validées');

    expect($sorties)
        ->toContain('v-if="!isCreateMode && hasActiveFilters"')
        ->toContain('Total bons')
        ->toContain('Total lignes')
        ->toContain('Quantité totale')
        ->toContain('Articles uniques')
        ->toContain('En attente')
        ->toContain('Validées');
});

it('calculates movement summaries from the filtered collection', function () {
    $mouvements = stockComponentSource('ListeMouvementsEntreeSortieStock.vue');

    expect($mouvements)
        ->toStartWith('<template>')
        ->toContain('v-if="hasActiveFilters"')
        ->toContain('stats.total')
        ->toContain('stats.articles_uniques')
        ->toContain('payload.stats')
        ->toContain('Articles uniques');
});

it('loads heavy stock form references on demand and batches invoice enrichment', function () {
    $entrees = stockComponentSource('EntreeStock.vue');
    $sorties = stockComponentSource('SortieStock.vue');
    $mouvements = stockComponentSource('ListeMouvementsEntreeSortieStock.vue');
    $controller = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/SortieStockController.php');

    expect($entrees)
        ->toContain('ensureReferentielsFormulaireLoaded()')
        ->toContain('ensureClientsLoaded()');

    expect($sorties)
        ->toContain('ensureArticlesEtCategoriesLoaded()')
        ->toContain('ensureAgencesFormulaireLoaded()')
        ->toContain('ensureClientsLoaded()');

    expect($mouvements)
        ->toContain('mouvementsRequestController?.abort()')
        ->toContain(".get('/articles', { params: { compact: 1 } })")
        ->toContain('ensureClientsLoaded()');

    expect($controller)
        ->not->toBeFalse()
        ->toContain("->whereIn('code_facture', \$codesFactures)")
        ->toContain("->keyBy('code_facture')")
        ->not->toContain("FactureVenteDirect::where('code_facture'");
});

it('reserves enough space for every stock action menu', function () {
    $categories = stockComponentSource('CategoriesArticlesForm.vue');
    $articles = stockComponentSource('ListeArticle.vue');
    $sorties = stockComponentSource('SortieStock.vue');

    expect($categories)
        ->toContain('class="overflow-x-auto pb-24"')
        ->toContain('<details class="category-actions-menu group relative inline-block text-left">');

    expect($articles)
        ->toContain('class="overflow-x-auto pb-24"')
        ->toContain('<details class="article-actions-menu group relative inline-block text-left">');

    expect($sorties)
        ->toContain('class="rounded-xl bg-white pb-56 shadow"')
        ->toContain('style="overflow-x: auto; overflow-y: visible"')
        ->toContain('<details class="stock-exit-actions-menu group relative inline-block text-left">')
        ->toContain('<summary')
        ->toContain("document.querySelectorAll('.stock-exit-actions-menu[open]')")
        ->toContain("event.currentTarget as Element | null)?.closest('details')?.removeAttribute('open')")
        ->not->toContain('toggleActionMenu')
        ->not->toContain('actionMenuSortie');
});
