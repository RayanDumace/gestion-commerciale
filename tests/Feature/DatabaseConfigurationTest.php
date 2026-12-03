<?php

use App\Services\DatabaseConfigService;
use Illuminate\Support\Facades\File;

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
