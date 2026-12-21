<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;

class MigrateWithProgress extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:migrate-with-progress
                            {--database= : Connexion de base de données à utiliser}
                            {--path=* : Chemin(s) des migrations}
                            {--realpath : Indique que les chemins fournis sont réels}
                            {--force : Force l\'exécution sans confirmation}';

    /**
     * @var string
     */
    protected $description = 'Applique les migrations en annonçant la progression (utilisé par l’écran de démarrage desktop).';

    public function handle(Migrator $migrator): int
    {
        $database = $this->option('database') ?: config('database.default');
        $paths = $this->migrationPaths($migrator);

        $migrator->usingConnection($database, function () use ($migrator) {
            $this->line('EM360_TOTAL='.$this->pendingMigrationsCount($migrator));
        });

        $done = 0;

        Event::listen(MigrationEnded::class, function () use (&$done) {
            $done += 1;
            $this->line('EM360_MIGRATED='.$done);
        });

        $options = [
            '--database' => $database,
            '--force' => true,
            '--no-interaction' => true,
        ];

        if (! empty($this->option('path'))) {
            $options['--path'] = $this->option('path');
            $options['--realpath'] = (bool) $this->option('realpath');
        }

        $exitCode = Artisan::call('migrate', array_filter($options), $this->output);

        $this->line('EM360_DONE='.$done);

        return $exitCode;
    }

    /**
     * @return array<int, string>
     */
    private function migrationPaths(Migrator $migrator): array
    {
        $paths = $this->option('path');

        if (empty($paths)) {
            return array_merge($migrator->paths(), [database_path('migrations')]);
        }

        return $paths;
    }

    private function pendingMigrationsCount(Migrator $migrator): int
    {
        try {
            $paths = $this->migrationPaths($migrator);
            $files = $migrator->getMigrationFiles($paths);
            $ran = $migrator->repositoryExists()
                ? $migrator->getRepository()->getRan()
                : [];

            return count(array_diff(array_keys($files), $ran));
        } catch (\Throwable) {
            return 0;
        }
    }
}
