<?php

use App\Providers\DatabaseConfigServiceProvider;

test('falls back to SQLite when the MySQL PDO driver is unavailable', function () {
    $originalEnvironment = $this->app['env'];
    $originalDefaultConnection = config('database.default');
    $originalSqliteConnection = config('database.connections.sqlite');

    try {
        $this->app['env'] = 'production';
        config(['database.default' => 'mysql']);

        $provider = new class($this->app) extends DatabaseConfigServiceProvider
        {
            protected function mysqlDriverAvailable(): bool
            {
                return false;
            }
        };

        $provider->boot();

        expect(config('database.default'))->toBe('sqlite')
            ->and(config('database.connections.sqlite.driver'))->toBe('sqlite');
    } finally {
        $this->app['env'] = $originalEnvironment;
        config([
            'database.default' => $originalDefaultConnection,
            'database.connections.sqlite' => $originalSqliteConnection,
        ]);
    }
});
