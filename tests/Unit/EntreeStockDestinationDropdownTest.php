<?php

test('stock entry destination suggestions stay visible and open upward for a single warehouse', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/EntreeStock.vue');

    expect($source)
        ->not->toBeFalse()
        ->toContain('title="Origine et destination"')
        ->toMatch('/title="Origine et destination"[\s\S]*?overflow-visible[\s\S]*?class="relative z-20"/')
        ->toContain("form.typeDestination === 'entrepot' ? 'bottom-full mb-1' : 'mt-1'");
});
