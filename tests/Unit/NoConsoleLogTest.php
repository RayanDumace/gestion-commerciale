<?php

it('does not contain console log calls in frontend source files', function () {
    $projectRoot = dirname(__DIR__, 2);
    $sourceFiles = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($projectRoot.'/resources/js'),
    );
    $filesWithConsoleLogs = [];

    foreach ($sourceFiles as $sourceFile) {
        if (! $sourceFile->isFile() || ! in_array($sourceFile->getExtension(), ['js', 'ts', 'vue'], true)) {
            continue;
        }

        $source = file_get_contents($sourceFile->getPathname());

        if (preg_match('/console\.log\s*\(/', $source) === 1) {
            $filesWithConsoleLogs[] = str_replace('\\', '/', substr($sourceFile->getPathname(), strlen($projectRoot) + 1));
        }
    }

    $rootJavascriptFiles = [$projectRoot.'/fix-axios.js'];

    foreach ($rootJavascriptFiles as $sourceFile) {
        if (is_file($sourceFile) && preg_match('/console\.log\s*\(/', file_get_contents($sourceFile)) === 1) {
            $filesWithConsoleLogs[] = basename($sourceFile);
        }
    }

    expect($filesWithConsoleLogs)->toBeEmpty();
});
