<?php

test('les sections principales sont résumées et les recherches sont dans les modals', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    expect($component)
        ->toContain('title="Informations client & agence"')
        ->toContain('title="Articles à facturer & taxes"')
        ->toContain('title="Paiement & commentaire"')
        ->toContain("ouvrirModal('client-agence')")
        ->toContain("ouvrirModal('articles-taxes')")
        ->toContain('Rechercher un article…')
        ->toContain('class="fixed z-[2000] overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-2xl ring-1 ring-slate-900/10"')
        ->not->toContain('description="')
        ->not->toContain('subtitle=');

    // Un seul bouton pour articles & taxes, un seul pour client & agence.
    expect(substr_count($component, "ouvrirModal('articles-taxes')"))->toBe(1);
    expect(substr_count($component, "ouvrirModal('client-agence')"))->toBe(1);
});
