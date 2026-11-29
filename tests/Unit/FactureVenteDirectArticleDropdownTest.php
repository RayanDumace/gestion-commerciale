<?php

test('les sections avec recherche affichent leurs résultats au-dessus des blocs suivants', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    expect(substr_count($component, 'overflow-visible'))->toBe(3)
        ->and($component)->toContain('title="Informations client"')
        ->and($component)->toContain('class="relative z-50"')
        ->and($component)->toContain('title="Agence & disponibilité"')
        ->and($component)->toContain('class="relative z-[45]"')
        ->and($component)->toContain('title="Articles à facturer"')
        ->and($component)->toContain('class="relative z-40"')
        ->and($component)->toContain('Rechercher un article…')
        ->and($component)->toContain('class="absolute top-full left-0 z-[100] mt-1 max-h-48 w-full overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-2xl"')
        ->and($component)->not->toContain('description="')
        ->and($component)->not->toContain('subtitle=')
        ->and(preg_match_all('/\bcompact\b(?!\s*:)/', $component))->toBe(6);
});
