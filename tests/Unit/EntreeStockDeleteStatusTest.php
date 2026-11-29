<?php

it('n\'écrit jamais le statut supprimee depuis les contrôleurs ou les modèles', function (): void {
    $fichiers = [];

    foreach (['Http/Controllers', 'Models'] as $dossier) {
        $iterateur = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(__DIR__.'/../../app/'.$dossier, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterateur as $fichier) {
            if ($fichier->isFile() && $fichier->getExtension() === 'php') {
                $fichiers[] = $fichier->getPathname();
            }
        }
    }

    $motifInterdit = "/(?:->statut\\s*=|['\"]statut['\"]\\s*=>)\\s*['\"]supprimee['\"]/i";

    $fichiersEnFaute = collect($fichiers)
        ->filter(fn (string $chemin): bool => preg_match($motifInterdit, (string) file_get_contents($chemin)) === 1)
        ->map(fn (string $chemin): string => str_replace(dirname(__DIR__, 2).DIRECTORY_SEPARATOR, '', $chemin))
        ->values()
        ->all();

    expect($fichiersEnFaute)->toBeEmpty();
});
