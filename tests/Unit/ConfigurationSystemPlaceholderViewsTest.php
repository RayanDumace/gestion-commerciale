<?php

test('configuration system menu views have a placeholder component', function (string $viewName): void {
    $path = dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/'.$viewName.'.vue';

    expect(file_exists($path))->toBeTrue();

    $source = file_get_contents($path);

    expect($source)
        ->toContain("import ModuleBientotDisponible from '@/components/ui/ModuleBientotDisponible.vue'")
        ->toContain('<ModuleBientotDisponible')
        ->toContain('prochainement');
})->with([
    'PersonnaliserInterface',
    'PontComptable',
    'AnnulerPont',
]);

test('shared placeholder displays a coming soon message', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/ui/ModuleBientotDisponible.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('Ce module sera bientôt disponible.')
        ->toContain('{{ titre }}')
        ->toContain('{{ description }}')
        ->toContain('<Clock3');
});

test('homepage maps configuration system menu entries to placeholder views', function (string $menuLabel, string $viewName): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Accueil.vue');

    expect($source)->toContain("'{$menuLabel}': '{$viewName}'");
})->with([
    ['Personnaliser interface', 'PersonnaliserInterface'],
    ['Pont comptable', 'PontComptable'],
    ['Annuler pont', 'AnnulerPont'],
]);
