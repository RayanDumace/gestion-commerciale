<?php

test('la colonne récapitulative suit la largeur de la fenêtre et non celle de l’écran', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/shared/DocumentFormLayout.vue');

    expect($component)
        ->toContain('@container mx-auto w-full max-w-[1600px]')
        ->toContain('@xl:grid-cols-[minmax(0,1fr)_340px]')
        ->toContain('@xl:sticky @xl:top-4')
        ->not->toContain(' items-start xl:grid-cols-')
        ->not->toContain(' space-y-3 xl:sticky');
});
