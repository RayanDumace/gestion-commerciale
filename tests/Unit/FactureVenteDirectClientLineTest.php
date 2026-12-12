<?php

test('les informations client sont résumées puis renseignées dans le modal combiné', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/FactureVenteDirect.vue');

    expect($component)
        ->toContain('<FormSection title="Informations client & agence"')
        ->toContain("ouvrirModal('client-agence')")
        ->toContain("{{ informationsClientRemplies || agenceRenseignee ? 'Modifier' : 'Définir' }}")
        ->toContain('clientPrincipalNom')
        ->toContain('commercialNom')
        ->toContain('activeModal === \'client-agence\'')
        ->toContain('Type de client')
        ->toContain('Client enregistré')
        ->toContain('Client comptoir')
        ->toContain('Rechercher un client…')
        ->toContain('{{ nomPersonne(commercialSelectionne) }}')
        ->toContain('{{ nomPersonne(commercial) }}')
        ->toContain('Changer')
        ->toContain('Acheteur <span class="text-rose-500">*</span>')
        ->toContain('Nom complet du client')
        ->toContain('v-model="form.client_comptoir_nom"')
        ->toContain('v-model="form.client_comptoir_telephone"')
        ->toContain('v-model="form.client_comptoir_adresse"')
        ->toContain('v-model="form.client_comptoir_email"')
        ->toContain('Valeur initiale : comptoir')
        ->toContain('form.value.client_comptoir_nom = form.value.client_comptoir_nom || \'comptoir\'');

    $deuxiemeLigneDebut = strpos($component, 'Commercial');
    expect($deuxiemeLigneDebut)->toBeGreaterThan(-1);
});
