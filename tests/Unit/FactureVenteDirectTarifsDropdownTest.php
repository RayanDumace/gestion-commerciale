<?php

test('les tarifs sont dans un menu déroulant aligné avec l’article', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    $start = strpos($component, '<FormSection title="Articles à facturer"');
    $end = strpos($component, '<FormSection title="Taxes & remises"', $start);
    $bloc = substr($component, $start, $end - $start);

    expect($start)
        ->toBeGreaterThan(-1)
        ->and($bloc)
        ->toContain('<div class="flex flex-wrap items-end gap-2">')
        ->toContain('Rechercher un article…')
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
        ->not->toContain('📍 Disponible dans :')
        ->not->toContain('stocks_par_agence')
        ->not->toContain('<p class="mb-1 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Tarifs disponibles</p>')
        ->not->toContain('hover:bg-blue-50/40');

    expect(strpos($bloc, 'Rechercher un article…'))
        ->toBeLessThan(strpos($bloc, 'aria-label="Tarifs disponibles"'));
});
