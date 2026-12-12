<?php

test('articles & taxes fusionnent dans une seule section avec un seul bouton', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    expect($component)
        ->toContain('<FormSection title="Articles à facturer & taxes"')
        ->toContain("ouvrirModal('articles-taxes')")
        ->toContain("{{ form.articles.length > 0 || taxesRemisesRemplies ? 'Modifier' : 'Définir' }}")
        ->toContain('Activer la remise')
        ->toContain('TVA client')
        ->toContain('Précompte')
        ->toContain('Escompte')
        ->toContain('Type de remise')
        ->toContain('Motif de remise')
        ->toContain('Justification')
        ->toContain('getMotifDescription(motifSelectionne)')
        ->toContain('Section optionnelle')
        ->not->toContain('min-h-[60px]')
        ->not->toContain('v-if="remiseSelectionnee"');

    $activer = strpos($component, 'Activer la remise');
    $tva = strpos($component, 'TVA client', (int) $activer);
    $precompte = strpos($component, 'Précompte', (int) $tva);
    $escompte = strpos($component, 'Escompte', (int) $precompte);

    expect($activer)
        ->toBeLessThan($tva)
        ->and($tva)
        ->toBeLessThan($precompte)
        ->and($precompte)
        ->toBeLessThan($escompte);
});
