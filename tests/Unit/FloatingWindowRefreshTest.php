<?php

test('floating window title bar exposes a refresh action that remounts its view', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/ui/FloatingWindow.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('@click.stop="refreshWindow"')
        ->toContain('title="Rafraîchir la fenêtre"')
        ->toContain(':key="refreshKey"')
        ->toContain('refreshKey.value += 1;');
});
