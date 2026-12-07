<?php

test('le dump de schéma SQLite est présent', function (): void {
    expect(is_file(database_path('schema/sqlite-schema.sql')))->toBeTrue();
});

test('le dump de schéma SQLite couvre toutes les migrations', function (): void {
    $path = database_path('schema/sqlite-schema.sql');

    expect(is_file($path))->toBeTrue();

    $dump = (string) file_get_contents($path);

    preg_match_all("/INSERT INTO migrations VALUES\\(\\d+,'([^']+)'/", $dump, $matches);

    $dumpedMigrations = $matches[1];

    $migrationFiles = collect(glob(database_path('migrations/*.php')))
        ->map(fn (string $file): string => basename($file, '.php'))
        ->values()
        ->all();

    $missingFromDump = array_values(array_diff($migrationFiles, $dumpedMigrations));

    expect($missingFromDump)->toBe([], 'Régénérez le dump avec : php artisan schema:dump --database=sqlite');
});

test('la base d\'installation livrée avec le build contient toutes les migrations et les seeders', function (): void {
    $path = database_path('install.sqlite');

    expect(is_file($path))->toBeTrue();

    $pdo = new PDO('sqlite:'.$path);

    $migrations = $pdo->query('SELECT migration FROM migrations')
        ->fetchAll(PDO::FETCH_COLUMN);

    $migrationFiles = collect(glob(database_path('migrations/*.php')))
        ->map(fn (string $file): string => basename($file, '.php'))
        ->values()
        ->all();

    expect(array_values(array_diff($migrationFiles, $migrations)))->toBe([], 'Régénérez la base avec : php artisan app:build-install-database')
        ->and((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn())->toBeGreaterThan(0);
});
