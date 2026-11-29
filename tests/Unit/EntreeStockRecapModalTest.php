<?php

test('stock entry confirmation uses a recap modal instead of a native confirm dialog', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/EntreeStock.vue');

    expect($source)
        ->not->toBeFalse()
        ->not->toContain('genererResumeEntree')
        ->not->toContain("confirm(`📋 Résumé de l'entrée en stock")
        ->toContain('showRecapModal.value = true;')
        ->toContain('function enregistrerEntree()')
        ->toContain('const recapEntree = computed(')
        ->toContain('Récapitulatif de l’entrée en stock')
        ->toContain('@click="enregistrerEntree"');
});
