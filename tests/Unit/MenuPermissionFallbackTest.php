<?php

test('menu permission resolution no longer warns for labels without a special mapping', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/utils/menuPermissions.js');

    expect($source)
        ->not->toBeFalse()
        ->not->toContain('Aucune permission trouvée pour le menu')
        ->not->toContain('console.warn')
        ->toContain('function generateViewPermissionFromLabel(menuLabel)')
        ->toContain('return [generateViewPermissionFromLabel(menuLabel)];');
});

test('canView delegates the view permission fallback to the shared resolver', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/composables/usePermissions.js');

    expect($source)
        ->not->toBeFalse()
        ->toContain('const permissions = getPermissionsForMenuLabel(viewName);')
        ->toContain('return permissions.some((permission) => hasPermission(permission));')
        ->not->toContain('permissionName = `view.${permissionName}`;');
});
