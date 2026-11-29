<?php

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
