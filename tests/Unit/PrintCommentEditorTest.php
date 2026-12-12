<?php

test('le modal de commentaire d’impression est téléporté au-dessus des autres modals', function (): void {
    $composant = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/ui/PrintCommentEditor.vue');

    expect($composant)
        ->toContain('<Teleport to="body">')
        ->toContain('</Teleport>')
        ->toContain('z-[1400]')
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('@click.self="$emit(\'close\')"');

    $ouverture = strpos($composant, '<Teleport to="body">');
    $overlay = strpos($composant, 'z-[1400]');
    $fermeture = strpos($composant, '</Teleport>');

    expect($ouverture)->not->toBeFalse()
        ->and($overlay)->not->toBeFalse()
        ->and($fermeture)->not->toBeFalse()
        ->and($ouverture)->toBeLessThan($overlay)
        ->and($overlay)->toBeLessThan($fermeture);
});

test('le modal de commentaire reste au-dessus du modal détails proforma', function (): void {
    $editeur = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/ui/PrintCommentEditor.vue');
    $proforma = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConsultProforma.vue');

    preg_match('/z-\[(\d+)\]/', $editeur, $zEditeur);
    preg_match('/aria-labelledby="proforma-details-title"[\s\S]{0,400}?z-\[(\d+)\]/', $proforma, $zProforma);

    if (! isset($zProforma[1])) {
        preg_match('/z-\[(\d+)\][\s\S]{0,400}?proforma-details-title/', $proforma, $zProforma);
    }

    expect((int) ($zEditeur[1] ?? 0))->toBeGreaterThan(0)
        ->and((int) ($zProforma[1] ?? 0))->toBeGreaterThan(0)
        ->and((int) ($zEditeur[1] ?? 0))->toBeGreaterThan((int) ($zProforma[1] ?? 0));
});
