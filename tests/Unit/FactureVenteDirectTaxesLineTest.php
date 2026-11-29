<?php

test('les taxes et la remise sont organisées sur des lignes compactes', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    $start = strpos($component, '<FormSection title="Taxes & remises"');
    $end = strpos($component, '<FormSection title="Paiement & commentaire"', $start);
    $bloc = substr($component, $start, $end - $start);

    expect($start)
        ->toBeGreaterThan(-1)
        ->and($bloc)
        ->toContain('<div class="flex flex-wrap items-center gap-2">')
        ->toContain('Activer la remise')
        ->toContain('TVA client')
        ->toContain('Précompte')
        ->toContain('Escompte')
        ->toContain('w-16 rounded-lg border')
        ->toContain('mt-2 flex flex-wrap items-center gap-2')
        ->toContain('Type de remise')
        ->toContain('Motif de remise')
        ->toContain('Justification')
        ->toContain('getMotifDescription(motifSelectionne)')
        ->not->toContain('grid grid-cols-1 gap-2 md:grid-cols-2')
        ->not->toContain('min-h-[60px]')
        ->not->toContain('v-if="remiseSelectionnee"');

    expect(strpos($bloc, 'Activer la remise'))
        ->toBeLessThan(strpos($bloc, 'TVA client'))
        ->and(strpos($bloc, 'TVA client'))
        ->toBeLessThan(strpos($bloc, 'Précompte'))
        ->and(strpos($bloc, 'Précompte'))
        ->toBeLessThan(strpos($bloc, 'Escompte'));
});
