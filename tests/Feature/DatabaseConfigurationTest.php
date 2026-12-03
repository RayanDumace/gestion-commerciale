<?php

use App\Models\SyncLog;
use App\Services\DatabaseConfigService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

it('uses safe sync defaults when the stored config predates sync settings', function () {
    $configPath = storage_path('app/testing_database_config_'.uniqid().'.json');

    File::put($configPath, json_encode([
        'type' => 'sqlite',
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => '',
        'username' => '',
        'password' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'connection_active' => false,
    ]));

    try {
        $service = new DatabaseConfigService;
        $property = new ReflectionProperty($service, 'configPath');
        $property->setValue($service, $configPath);

        $config = $service->getConfig();

        expect($config['type'])->toBe('sqlite')
            ->and($config['sync_mode'])->toBe('manual')
            ->and($config['sync_interval_minutes'])->toBe(30);

        File::put($configPath, json_encode([
            'type' => 'sqlite',
            'sync_mode' => 'automatic',
            'sync_interval_minutes' => 45,
        ]));

        $config = $service->getConfig();

        expect($config['sync_mode'])->toBe('automatic')
            ->and($config['sync_interval_minutes'])->toBe(45);
    } finally {
        File::delete($configPath);
    }
});

it('returns a sync report with per-table details and run types', function () {
    Schema::dropIfExists('sync_logs');
    Schema::create('sync_logs', function (Blueprint $table): void {
        $table->id();
        $table->string('direction', 10);
        $table->string('status', 20);
        $table->timestamp('started_at');
        $table->timestamp('finished_at')->nullable();
        $table->unsignedInteger('pushed_count')->default(0);
        $table->unsignedInteger('pulled_count')->default(0);
        $table->unsignedInteger('conflict_count')->default(0);
        $table->text('error')->nullable();
        $table->json('meta')->nullable();
        $table->timestamps();
    });

    SyncLog::query()->create([
        'direction' => 'pull',
        'status' => 'success',
        'started_at' => now()->subSeconds(2),
        'finished_at' => now(),
        'pulled_count' => 4,
        'conflict_count' => 1,
        'meta' => [
            'pending' => 2,
            'tables' => [
                'clients' => ['applied' => 4, 'conflicts' => 1, 'pending' => 2],
            ],
            'details' => [
                [
                    'direction' => 'pull',
                    'table' => 'clients',
                    'uuid' => 'uuid-client-1',
                    'operation' => 'updated',
                    'result' => 'applied',
                    'label' => 'Client A',
                ],
            ],
        ],
    ]);

    SyncLog::query()->create([
        'direction' => 'push',
        'status' => 'success',
        'started_at' => now()->subSeconds(1),
        'finished_at' => now(),
        'pushed_count' => 3,
        'pulled_count' => 5,
        'conflict_count' => 0,
        'meta' => [
            'mode' => 'reconcile',
            'tables' => [
                'articles' => ['sent' => 3, 'applied' => 5, 'conflicts' => 0, 'pending' => 0],
            ],
        ],
    ]);

    SyncLog::query()->create([
        'direction' => 'push',
        'status' => 'success',
        'started_at' => now(),
        'finished_at' => now(),
        'pushed_count' => 1,
        'meta' => ['parent_id' => 2, 'tables' => ['articles' => ['sent' => 1]]],
    ]);

    $this->withoutMiddleware();

    $response = $this->getJson('/api/database-settings/sync-report?limit=10');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'report.runs')
        ->assertJsonPath('report.runs.0.type', 'complete')
        ->assertJsonPath('report.runs.0.pushed_count', 3)
        ->assertJsonPath('report.runs.0.tables.articles.applied', 5)
        ->assertJsonPath('report.runs.1.type', 'partial')
        ->assertJsonPath('report.runs.1.direction', 'pull')
        ->assertJsonPath('report.runs.1.pending_count', 2)
        ->assertJsonPath('report.runs.1.tables.clients.conflicts', 1)
        ->assertJsonPath('report.runs.1.details.0.label', 'Client A')
        ->assertJsonPath('report.runs.1.details.0.result', 'applied');
});

it('uses the supported PDO MySQL SSL CA attribute', function () {
    $previousSslCaPath = getenv('MYSQL_ATTR_SSL_CA');
    $sslCaPath = '/tmp/mysql-ca.pem';

    putenv("MYSQL_ATTR_SSL_CA={$sslCaPath}");

    try {
        $databaseConfiguration = require config_path('database.php');
    } finally {
        $previousSslCaPath === false
            ? putenv('MYSQL_ATTR_SSL_CA')
            : putenv("MYSQL_ATTR_SSL_CA={$previousSslCaPath}");
    }

    $sslCaAttribute = PHP_VERSION_ID >= 80500
        ? \Pdo\Mysql::ATTR_SSL_CA
        : \PDO::MYSQL_ATTR_SSL_CA;

    expect($databaseConfiguration['connections']['mysql']['options'])
        ->toHaveKey($sslCaAttribute, $sslCaPath)
        ->and($databaseConfiguration['connections']['mariadb']['options'])
        ->toHaveKey($sslCaAttribute, $sslCaPath);
});
