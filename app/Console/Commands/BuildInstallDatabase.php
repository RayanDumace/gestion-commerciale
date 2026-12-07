<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BuildInstallDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:build-install-database';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère database/install.sqlite (schéma migré + seeders) livré avec le build.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $path = database_path('install.sqlite');

        File::delete([$path, $path.'-wal', $path.'-shm']);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, '');

        $previousDefault = config('database.default');

        config([
            'database.connections.install' => [
                'driver' => 'sqlite',
                'database' => $path,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('install');
        config(['database.default' => 'install']);

        try {
            $this->info('Application des migrations...');

            $migrateExitCode = Artisan::call('migrate', [
                '--database' => 'install',
                '--force' => true,
                '--no-interaction' => true,
            ]);

            $this->line(Artisan::output());

            if ($migrateExitCode !== 0) {
                $this->error('Les migrations ont échoué.');

                return self::FAILURE;
            }

            $this->info('Insertion des données de référence...');

            $seedExitCode = Artisan::call('db:seed', [
                '--database' => 'install',
                '--force' => true,
                '--no-interaction' => true,
            ]);

            $this->line(Artisan::output());

            if ($seedExitCode !== 0) {
                $this->error('Les seeders ont échoué.');

                return self::FAILURE;
            }
        } finally {
            DB::purge('install');
            config(['database.default' => $previousDefault]);
        }

        $pdo = new \PDO('sqlite:'.$path);
        $tables = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table'")->fetchColumn();
        $migrations = (int) $pdo->query('SELECT COUNT(*) FROM migrations')->fetchColumn();
        $users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $pdo = null;

        if ($tables === 0 || $migrations === 0 || $users === 0) {
            $this->error('La base générée est incomplète.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Base d\'installation générée : %s (%d tables, %d migrations, %d utilisateur).',
            $path,
            $tables,
            $migrations,
            $users
        ));

        return self::SUCCESS;
    }
}
