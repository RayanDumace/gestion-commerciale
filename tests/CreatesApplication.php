<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Crée l'application pour les tests.
     */
    public function createApplication(): \Illuminate\Foundation\Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        if ($app->environment('testing')) {
            $sqliteConfig = config('database.connections.sqlite');
            $sqliteConfig['database'] = ':memory:';

            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite' => $sqliteConfig,
                'database.connections.mysql' => $sqliteConfig,
            ]);
        }

        if (! $app->environment('testing') || config('database.default') !== 'sqlite') {
            throw new \RuntimeException(sprintf(
                'Les tests doivent utiliser SQLite en environnement testing (environnement=%s, base=%s).',
                $app->environment(),
                config('database.default'),
            ));
        }

        return $app;
    }
}
