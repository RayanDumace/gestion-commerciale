<?php

use App\Services\SqliteDatabaseManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

function temporarySqlitePath(string $prefix): string
{
    $directory = storage_path('framework/testing/'.$prefix.'_'.uniqid());

    File::ensureDirectoryExists($directory);

    return $directory.'/database.sqlite';
}

it('uses the writable configured SQLite path outside NativePHP', function (): void {
    $path = temporarySqlitePath('configured');

    config([
        'nativephp-internal.running' => false,
        'database.connections.sqlite.database' => $path,
    ]);

    expect((new SqliteDatabaseManager)->path())->toBe($path);
});

it('uses the persistent NativePHP database path in production', function (): void {
    $path = temporarySqlitePath('native');
    $previousDebug = config('app.debug');

    try {
        config([
            'app.debug' => false,
            'nativephp-internal.running' => true,
            'nativephp-internal.database_path' => $path,
        ]);

        expect((new SqliteDatabaseManager)->path())->toBe($path);
    } finally {
        config(['app.debug' => $previousDebug]);
    }
});

it('adopts a legacy database into the persistent location', function (): void {
    $source = temporarySqlitePath('legacy');
    $target = temporarySqlitePath('persistent');

    $pdo = new PDO('sqlite:'.$source);
    $pdo->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY, name TEXT)');
    $pdo->exec("INSERT INTO clients (name) VALUES ('Client historique')");
    $pdo = null;

    (new SqliteDatabaseManager)->adoptLegacy($target, [$source]);

    expect(is_file($target))->toBeTrue();

    $pdo = new PDO('sqlite:'.$target);

    expect($pdo->query('SELECT name FROM clients')->fetchColumn())->toBe('Client historique');
});

it('adopts a legacy database even when the target is an empty initialized SQLite file', function (): void {
    $source = temporarySqlitePath('legacy-content');
    $target = temporarySqlitePath('empty-target');

    $sourcePdo = new PDO('sqlite:'.$source);
    $sourcePdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
    $sourcePdo->exec("INSERT INTO users (name) VALUES ('Administrateur')");
    $sourcePdo = null;

    // Reproduit le fichier vide de 4 Ko créé par NativePHP (PRAGMA WAL).
    $targetPdo = new PDO('sqlite:'.$target);
    $targetPdo->exec('PRAGMA journal_mode=WAL');
    $targetPdo = null;

    expect(filesize($target))->toBeGreaterThan(0);

    (new SqliteDatabaseManager)->adoptLegacy($target, [$source]);

    $targetPdo = new PDO('sqlite:'.$target);

    expect($targetPdo->query('SELECT name FROM users')->fetchColumn())->toBe('Administrateur');
});

it('does not overwrite a database that already contains data', function (): void {
    $source = temporarySqlitePath('old');
    $target = temporarySqlitePath('current');

    $sourcePdo = new PDO('sqlite:'.$source);
    $sourcePdo->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY, name TEXT)');
    $sourcePdo->exec("INSERT INTO clients (name) VALUES ('Ancienne base')");
    $sourcePdo = null;

    $targetPdo = new PDO('sqlite:'.$target);
    $targetPdo->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY, name TEXT)');
    $targetPdo->exec("INSERT INTO clients (name) VALUES ('Base actuelle')");
    $targetPdo = null;

    (new SqliteDatabaseManager)->adoptLegacy($target, [$source]);

    $targetPdo = new PDO('sqlite:'.$target);

    expect($targetPdo->query('SELECT name FROM clients')->fetchColumn())->toBe('Base actuelle');
});

it('tracks a pending seed next to the database', function (): void {
    $database = temporarySqlitePath('seed');
    $manager = new SqliteDatabaseManager;

    expect($manager->needsSeeding($database))->toBeFalse();

    $manager->markNeedsSeeding($database);

    expect($manager->needsSeeding($database))->toBeTrue()
        ->and($manager->seedingMarkerPath($database))->toBe(dirname($database).'/.needs-seed');

    $manager->clearSeedingMarker($database);

    expect($manager->needsSeeding($database))->toBeFalse();
});

it('backs up the database only once per application version', function (): void {
    $database = temporarySqlitePath('backup');
    $backupDirectory = dirname($database).'/backups';

    $pdo = new PDO('sqlite:'.$database);
    $pdo->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY)');
    $pdo = null;

    config(['nativephp-internal.running' => true]);

    $manager = new SqliteDatabaseManager;

    $first = $manager->backupForVersion($database, '1.2.0', $backupDirectory);
    $second = $manager->backupForVersion($database, '1.2.0', $backupDirectory);

    expect($first)->not->toBeNull()
        ->and(is_file($first))->toBeTrue()
        ->and($second)->toBeNull()
        ->and(glob($backupDirectory.'/database-*.sqlite'))->toHaveCount(1);
});

it('applies new migrations to an existing database without losing data', function (): void {
    $database = temporarySqlitePath('upgrade');
    $migrations = dirname($database).'/migrations';

    File::ensureDirectoryExists($migrations);

    $pdo = new PDO('sqlite:'.$database);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
    $pdo->exec("INSERT INTO users (name) VALUES ('Alice')");
    $pdo->exec('CREATE TABLE migrations (id INTEGER PRIMARY KEY AUTOINCREMENT, migration TEXT NOT NULL, batch INTEGER NOT NULL)');
    $pdo->exec("INSERT INTO migrations (migration, batch) VALUES ('0001_01_01_000000_create_users_table', 1)");
    $pdo = null;

    File::put($migrations.'/2026_01_01_000000_add_email_to_users_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlite_upgrade_test';

    public function up(): void
    {
        Schema::connection('sqlite_upgrade_test')->table('users', function (Blueprint $table): void {
            $table->string('email')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('sqlite_upgrade_test')->table('users', function (Blueprint $table): void {
            $table->dropColumn('email');
        });
    }
};
PHP);

    config([
        'database.connections.sqlite_upgrade_test' => [
            'driver' => 'sqlite',
            'database' => $database,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    DB::purge('sqlite_upgrade_test');

    try {
        $exitCode = Artisan::call('migrate', [
            '--database' => 'sqlite_upgrade_test',
            '--path' => $migrations,
            '--realpath' => true,
            '--force' => true,
        ]);

        expect($exitCode)->toBe(0);

        $pdo = new PDO('sqlite:'.$database);

        $columns = array_column(
            $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC),
            'name'
        );

        expect($columns)->toContain('email')
            ->and($pdo->query('SELECT name FROM users WHERE id = 1')->fetchColumn())->toBe('Alice')
            ->and($pdo->query("SELECT COUNT(*) FROM migrations WHERE migration LIKE '%add_email_to_users_table'")->fetchColumn())->toBe(1);
    } finally {
        DB::purge('sqlite_upgrade_test');
    }
});
