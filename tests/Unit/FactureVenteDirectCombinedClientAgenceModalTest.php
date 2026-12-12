<?php

test('informations client et agence sont une seule section avec un seul bouton vers un modal commun', function (): void {
    $component = (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    expect($component)
        ->toContain('title="Informations client & agence"')
        ->toContain("ouvrirModal('client-agence')")
        ->toContain("{{ informationsClientRemplies || agenceRenseignee ? 'Modifier' : 'Définir' }}")
        ->toContain("activeModal === 'client-agence'");

    expect(substr_count($component, "ouvrirModal('client-agence')"))->toBe(1);

    // Le contenu existe toujours dans le modal commun.
    expect($component)
        ->toContain('title="Informations client"')
        ->toContain('title="Agence & disponibilité"')
        ->toContain('v-model="form.acheteur"')
        ->toContain('v-model="form.commercial_id"')
        ->toContain('v-model="autresAgencesActive"');
});
