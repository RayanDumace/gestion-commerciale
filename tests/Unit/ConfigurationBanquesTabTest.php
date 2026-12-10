<?php

function sourceConfigurationCaisses(): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/components/viewsExSafe/ConfigurationCaisses.vue');

    expect($source)->not->toBeFalse();

    return $source;
}

test('la configuration caisses propose un onglet de configuration des banques', function (): void {
    $source = sourceConfigurationCaisses();

    expect($source)
        ->toContain("ongletActif === 'banques'")
        ->toContain('Configuration banques')
        ->toContain('Configuration des banques')
        ->toContain('Nouvelle banque');
});

test('le formulaire banque expose identification contacts et compte bancaire', function (): void {
    $source = sourceConfigurationCaisses();

    expect($source)
        ->toContain('Identification')
        ->toContain('Contacts')
        ->toContain('Compte bancaire')
        ->toContain('formBanque.code')
        ->toContain('formBanque.libelle')
        ->toContain('formBanque.code_journal')
        ->toContain('formBanque.compte')
        ->toContain('formBanque.adresse')
        ->toContain('formBanque.telephone')
        ->toContain('formBanque.email');
});

test('le code journal et le numero de compte proposent des suggestions libellees', function (): void {
    $source = sourceConfigurationCaisses();

    expect($source)
        ->toContain('suggestionsJournalAffichees')
        ->toContain('suggestionsCompteAffichees')
        ->toContain('suggestions-panel')
        ->toContain('suggestion-item')
        ->toContain('libelleCompteSelectionne')
        ->toContain('choisirSuggestion')
        ->toContain('Journal banque principal')
        ->toContain('Banques locales — compte principal')
        ->toContain('chargerReferentielsComptables')
        ->toContain("axiosInstance.get('/journal-comptables'")
        ->toContain("axiosInstance.get('/comptes-standards'")
        ->toContain("axiosInstance.get('/comptes-comptables/lookup'")
        ->toContain('journauxComptables')
        ->toContain('comptesComptables')
        ->toContain('onSaisieCompte');
});

test('la classe est deduite du numero de compte et affiche son libelle', function (): void {
    $source = sourceConfigurationCaisses();

    expect($source)
        ->toContain('classeBanqueCalculee')
        ->toContain('libelleClasseBanque')
        ->toContain("'5': 'Trésorerie'")
        ->toContain('Compte')
        ->toContain('Aperçu comptable')
        ->toContain(':value="classeBanqueCalculee"')
        ->toContain('readonly');
});

test('la configuration banques utilise les routes banques existantes', function (): void {
    $source = sourceConfigurationCaisses();

    expect($source)
        ->toContain("axiosInstance.get('/banques'")
        ->toContain("axiosInstance.post('/banques'")
        ->toContain('axiosInstance.put(`/banques/${formBanque.id}`,')
        ->toContain('axiosInstance.delete(`/banques/${banqueASupprimer.value.id}`')
        ->toContain('axiosInstance.patch(`/banques/${banque.id}/toggle-status`');
});
