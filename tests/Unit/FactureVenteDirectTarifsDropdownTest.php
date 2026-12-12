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

    // Les tarifs restent accessibles via un menu déroulant dans la ligne d'article.
    expect($component)
        ->toContain('aria-label="Tarifs disponibles"')
        ->toContain('title="Tarifs disponibles"')
        ->toContain('@change="onTypePrixChange(ligne)"')
        ->toContain('<option value="">Tarifs disponibles</option>')
        ->toContain('value="grossiste"')
        ->toContain('value="detailant"')
        ->toContain('value="relationnel"')
        ->toContain('value="passager"')
        ->toContain('value="supermarche"')
        ->toContain('value="caviste"')
        ->toContain('value="special"')
        ->not->toContain('📍 Disponible dans :');
});
