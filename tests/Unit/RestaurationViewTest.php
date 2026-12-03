<?php

test('la restauration a un design moderne avec dépôt de fichier et formats acceptés', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Restauration.vue');

    expect($component)
        ->toContain('Restauration des données')
        ->toContain('Glissez-déposez votre fichier ici')
        ->toContain('Choisir un fichier')
        ->toContain('accept=".json,.zip,application/json,application/zip"')
        ->toContain('Formats acceptés : JSON ou ZIP')
        ->toContain('Conserver les données déjà présentes')
        ->toContain('Lancer la restauration');
});

test('la restauration ne montre pas d’informations techniques à l’utilisateur', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Restauration.vue');

    expect($component)
        ->not->toContain('base de données')
        ->not->toContain('Format JSON unique')
        ->not->toContain('Fichier JSON')
        ->not->toContain('schéma actuel')
        ->not->toContain('Tables traitées')
        ->not->toContain('Tables absentes')
        ->not->toContain('result.tables.join');
});

test('la restauration affiche un résultat lisible sans noms techniques', function () {
    $component = file_get_contents(dirname(__DIR__, 2).'/resources/js/pages/Restauration.vue');

    expect($component)
        ->toContain('Restauration terminée')
        ->toContain('Restaurés')
        ->toContain('Ignorés')
        ->toContain('Données traitées')
        ->toContain('formatBackupTableLabel')
        ->toContain('Certaines données de la sauvegarde ne sont pas disponibles');
});
