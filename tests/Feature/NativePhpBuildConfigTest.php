<?php

it('excludes databases and local database config from the NativePHP build', function (): void {
    $patterns = config('nativephp.cleanup_exclude_files');

    expect($patterns)->toContain('database/*.sqlite*')
        ->and($patterns)->toContain('storage/app/*.sqlite*')
        ->and($patterns)->toContain('storage/app/database_config.json');

    $excluded = collect($patterns)
        ->contains(fn (string $pattern): bool => fnmatch($pattern, 'database/database.sqlite')
            || fnmatch($pattern, 'database/database - Copie.sqlitee'));

    expect($excluded)->toBeTrue();
});

it('excludes sensitive local exports from the NativePHP build', function (): void {
    $patterns = config('nativephp.cleanup_exclude_files');

    $isExcluded = fn (string $file): bool => collect($patterns)
        ->contains(fn (string $pattern): bool => fnmatch($pattern, $file));

    expect($isExcluded('storage/app/database_export.json'))->toBeTrue()
        ->and($isExcluded('storage/app/access_data_export.json'))->toBeTrue()
        ->and($isExcluded('storage/app/rapport_identifiants_2025-10-01_201754.txt'))->toBeTrue();
});

it('ships the pre-migrated install database with the NativePHP build', function (): void {
    $patterns = config('nativephp.cleanup_include_files');

    expect($patterns)->toContain('database/install.sqlite');
});
