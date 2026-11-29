<?php

test('les composants partagés proposent un mode compact sans modifier les autres vues', function () {
    $layout = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/shared/DocumentFormLayout.vue');
    $section = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/shared/FormSection.vue');

    expect($layout)
        ->toContain('compact?: boolean;')
        ->toContain('compact: false')
        ->toContain("compact ? 'px-3 py-2.5 lg:px-4 lg:py-3' : 'px-4 py-4 lg:px-6 lg:py-5'")
        ->toContain("compact ? 'mt-3 gap-3' : 'mt-4 gap-4'")
        ->toContain("[iconToneClass, compact ? 'h-8 w-8 text-sm' : 'h-9 w-9 text-base']")
        ->not->toContain(':class="iconToneClass"')
        ->and($section)
        ->toContain('compact?: boolean;')
        ->toContain('compact: false')
        ->toContain("compact ? 'gap-3 px-3 py-2' : 'gap-4 px-4 py-3'")
        ->toContain("compact ? 'p-3' : 'p-4'");
});
