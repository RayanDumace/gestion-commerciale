<?php

test('proforma agency suggestions are teleported and follow the field so they stay visible', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('ref="champAgenceRef"')
        ->toContain('<Teleport to="body">')
        ->toContain(':style="styleSuggestionsAgence"')
        ->toContain("position: 'fixed'")
        ->toContain('window.innerHeight - rect.top + 4')
        ->toContain("window.addEventListener('scroll', suivrePositionSuggestionsAgence, true)")
        ->toContain("window.removeEventListener('resize', suivrePositionSuggestionsAgence)");
});

test('proforma agency search panel keeps a clear empty state without debug details', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/Proforma.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('@keydown="onAgenceKeydown"')
        ->toContain('Agences disponibles')
        ->toContain('${filteredAgences.length} résultat(s)')
        ->toContain('Aucune agence trouvée. Essayez un autre nom ou une autre ville.')
        ->not->toContain('Total agences')
        ->not->toContain('Vérifiez la connexion');
});
