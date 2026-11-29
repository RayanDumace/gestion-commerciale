<?php

function stockCatalogueComponentSource(string $component): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/'.$component);

    expect($source)->not->toBeFalse();

    return $source;
}

it('redesigns the families of articles view without losing catalogue behaviour', function () {
    $source = stockCatalogueComponentSource('viewsExSafe/CategoriesArticlesForm.vue');

    expect($source)
        ->toStartWith('<template>')
        ->toContain('Familles d’articles')
        ->toContain('class="overflow-x-auto pb-24"')
        ->toContain('<FormSection')
        ->toContain('<PaginationSimple')
        ->toContain('<Teleport to="body">')
        ->toContain('z-[9999]')
        ->toContain('chargerCategories(page)')
        ->toContain('categoriesRequestController?.abort()')
        ->toContain('/categories/export/${format}')
        ->toMatch('/closeActionMenu\(\$event\);\s*voirDetailsCategorie\(categorie\);/')
        ->not->toContain('pb-56')
        ->not->toContain('text-green-800');
});

it('redesigns the articles view while preserving every business action', function () {
    $source = stockCatalogueComponentSource('viewsExSafe/ListeArticle.vue');

    expect($source)
        ->toStartWith('<template>')
        ->toContain('>Articles</h1>')
        ->toContain('class="overflow-x-auto pb-24"')
        ->toContain('<FormSection')
        ->toContain('<PaginationSimple')
        ->toContain('<Teleport to="body">')
        ->toContain('z-[9999]')
        ->toContain('compact: 1')
        ->toContain('parametresArticles(page)')
        ->toContain('articlesRequestController?.abort()')
        ->toContain('genererCodeArticle()')
        ->toContain('togglePrixTooltip(article.id, $event)')
        ->toContain('getPrixCount(article)')
        ->toContain('/articles/export/${format}')
        ->toContain('<ArticleDetailsModal')
        ->toMatch('/closeActionMenu\(\$event\);\s*confirmDelete\(article\.id\);/')
        ->toContain('fermerModauxAuClavier')
        ->not->toContain('pb-56')
        ->not->toContain('bg-green-500');
});

it('renders article details in a modern floating modal', function () {
    $source = stockCatalogueComponentSource('modals/ArticleDetailsModal.vue');

    expect($source)
        ->toStartWith('<template>')
        ->toContain('<Teleport to="body">')
        ->toContain('z-[9999]')
        ->toContain('@click.self="close"')
        ->toContain("emit('edit', props.article)")
        ->toContain("emit('print', article)")
        ->toContain('modal-details-print')
        ->not->toContain('z-50 flex items-center justify-center bg-black/50');
});
