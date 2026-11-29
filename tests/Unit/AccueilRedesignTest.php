<?php

test('homepage does not expose database connection information', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Accueil.vue');

    expect($source)
        ->not->toBeFalse()
        ->not->toContain('dbConnectionType')
        ->not->toContain('database-settings')
        ->not->toContain('Connexion base de données')
        ->not->toContain('MySQL')
        ->not->toContain('SQLite');
});

test('homepage journal covers the latest updates including the location module', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Accueil.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('const nouveautes = [')
        ->toContain("titre: 'Module de location'")
        ->toContain("titre: 'Tournées & feuilles de route'")
        ->toContain("titre: 'Analyse du chiffre d’affaires'")
        ->toContain("titre: 'Performance & commissions'")
        ->toContain("titre: 'Synchronisation des données'")
        ->toContain("titre: 'Interfaces & listes'")
        ->toContain("titre: 'Suivi de livraison'")
        ->toContain("titre: 'Présence en ligne'")
        ->toContain("titre: 'Espace rôles & permissions'")
        ->toContain("titre: 'Navigation repliable'")
        ->toContain('Version IV.4.0.0 · 23 novembre 2026');
});

test('homepage quick access exposes the location module', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Accueil.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain("titre: 'Créer Location'")
        ->toContain('icon: CalendarClock')
        ->toContain("'Créer Location': 'LocationManager'");
});

test('homepage menu items all resolve to a view', function (): void {
    $basePath = dirname(__DIR__, 2);
    $source = file_get_contents($basePath.'/resources/js/pages/Accueil.vue');

    expect($source)->not->toBeFalse();

    preg_match('/const viewMap: Record<string, string> = \{(.*?)\n\};/s', $source, $viewMapMatches);
    preg_match('/const originalMenuItems: MenuItemType\[\] = \[(.*?)\n\];/s', $source, $menuMatches);

    expect($viewMapMatches)->toHaveCount(2)
        ->and($menuMatches)->toHaveCount(2);

    $viewKeys = [];
    preg_match_all("/(?:'([^']+)'|\"([^\"]+)\"|([A-Za-z_$][\w$]*))\s*:\s*'/u", $viewMapMatches[1], $keyMatches, PREG_SET_ORDER);

    foreach ($keyMatches as $match) {
        foreach ([1, 2, 3] as $group) {
            if (isset($match[$group]) && $match[$group] !== '') {
                $viewKeys[] = $match[$group];
                break;
            }
        }
    }

    $menuItems = [];

    foreach (explode("\n", $menuMatches[1]) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '//') || str_starts_with($line, 'label:')) {
            continue;
        }

        preg_match_all("/'([^']+)'|\"([^\"]+)\"/u", $line, $itemMatches, PREG_SET_ORDER);

        foreach ($itemMatches as $match) {
            foreach ([1, 2] as $group) {
                if (isset($match[$group]) && $match[$group] !== '') {
                    $menuItems[] = $match[$group];
                    break;
                }
            }
        }
    }

    $missing = array_values(array_unique(array_diff($menuItems, $viewKeys)));

    expect($missing)->toBeEmpty()
        ->and($viewKeys)->toContain('Écritures Comptables')
        ->and(file_exists($basePath.'/resources/js/components/viewsExSafe/EcrituresComptables.vue'))->toBeTrue();
});

test('homepage template icons are imported from lucide', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Accueil.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('<LayoutGrid class="h-5 w-5" />')
        ->toContain('    LayoutGrid,')
        ->toContain("} from 'lucide-vue-next';");
});
