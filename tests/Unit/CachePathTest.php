<?php

use App\Support\CachePath;
use Illuminate\Foundation\Application;

it('extracts the drive prefix from Windows cache paths', function (): void {
    expect(CachePath::windowsDrivePrefix('C:\\Users\\encore_plus\\AppData\\Roaming\\exceltax-manager-360\\bootstrap\\cache\\config.php'))
        ->toBe('C:')
        ->and(CachePath::windowsDrivePrefix('D:/data/cache/packages.php'))
        ->toBe('D:');
});

it('ignores paths Laravel already treats as absolute or relative', function (): void {
    expect(CachePath::windowsDrivePrefix('/home/user/bootstrap/cache/config.php'))->toBeNull()
        ->and(CachePath::windowsDrivePrefix('bootstrap/cache/config.php'))->toBeNull()
        ->and(CachePath::windowsDrivePrefix('C:relative'))->toBeNull()
        ->and(CachePath::windowsDrivePrefix(null))->toBeNull()
        ->and(CachePath::windowsDrivePrefix(''))->toBeNull();
});

it('makes Laravel treat a Windows cache path as absolute', function (): void {
    $previous = getenv('APP_PACKAGES_CACHE');
    $windowsPath = 'C:\\Users\\encore_plus\\AppData\\Roaming\\exceltax-manager-360\\bootstrap\\cache\\packages.php';

    putenv('APP_PACKAGES_CACHE='.$windowsPath);
    $_SERVER['APP_PACKAGES_CACHE'] = $windowsPath;

    try {
        $app = new Application('/tmp/app-bundle');

        $app->addAbsoluteCachePathPrefix(CachePath::windowsDrivePrefix($windowsPath));

        expect($app->getCachedPackagesPath())->toBe($windowsPath);
    } finally {
        if ($previous === false) {
            putenv('APP_PACKAGES_CACHE');
            unset($_SERVER['APP_PACKAGES_CACHE']);
        } else {
            putenv('APP_PACKAGES_CACHE='.$previous);
            $_SERVER['APP_PACKAGES_CACHE'] = $previous;
        }
    }
});

it('keeps the old behaviour for paths without a drive prefix', function (): void {
    $previous = getenv('APP_PACKAGES_CACHE');

    putenv('APP_PACKAGES_CACHE=bootstrap/cache/packages.php');
    $_SERVER['APP_PACKAGES_CACHE'] = 'bootstrap/cache/packages.php';

    try {
        $app = new Application('/tmp/app-bundle');

        expect($app->getCachedPackagesPath())->toBe('/tmp/app-bundle/bootstrap/cache/packages.php');
    } finally {
        if ($previous === false) {
            putenv('APP_PACKAGES_CACHE');
            unset($_SERVER['APP_PACKAGES_CACHE']);
        } else {
            putenv('APP_PACKAGES_CACHE='.$previous);
            $_SERVER['APP_PACKAGES_CACHE'] = $previous;
        }
    }
});
