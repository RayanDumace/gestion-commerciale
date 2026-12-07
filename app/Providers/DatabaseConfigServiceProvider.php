<?php

namespace App\Providers;

use App\Services\DatabaseConfigService;
use App\Services\SqliteDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class DatabaseConfigServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Les tests créent et suppriment des schémas temporaires : ils ne doivent
        // jamais pouvoir basculer sur la base MySQL réelle.
        if ($this->app->environment('testing')) {
            return;
        }

        // S'assurer d'abord que SQLite est configuré correctement
        // Cela garantit qu'en cas d'erreur, SQLite sera utilisé
        $this->configureDatabase();

        // Reprendre une base existante et préparer les données d'installation.
        $this->prepareDatabase();
    }

    /**
     * Détermine la connexion à utiliser (MySQL si disponible et activé, sinon SQLite).
     */
    private function configureDatabase(): void
    {
        $this->ensureSqliteConfig();

        // Le binaire PHP embarqué par NativePHP ne contient pas toujours pdo_mysql.
        // Éviter une tentative de connexion inutile (et un avertissement) dans ce cas.
        if (! $this->mysqlDriverAvailable()) {
            \Log::debug('Pilote PDO MySQL indisponible, utilisation de SQLite');

            return;
        }

        try {
            $configService = app(DatabaseConfigService::class);
            $config = $configService->getConfig();

            // Vérifier si le fichier de configuration existe
            $configFileExists = file_exists(storage_path('app/database_config.json'));

            // Mettre à jour la configuration Laravel avec les paramètres du fichier JSON
            // Seulement si le fichier existe ET contient un type valide ET connection_active est true
            if ($configFileExists && $config && isset($config['type']) && $config['type'] !== 'sqlite') {
                // Si le type est MySQL, vérifier que la connexion doit être activée
                if ($config['type'] === 'mysql') {
                    // NE PAS activer MySQL automatiquement si connection_active n'est pas explicitement true
                    // Cela permet de sauvegarder des paramètres MySQL sans activer la connexion
                    $connectionActive = $config['connection_active'] ?? false;

                    if (! $connectionActive) {
                        // La connexion MySQL n'est pas activée, utiliser SQLite
                        \Log::info('Configuration MySQL sauvegardée mais non activée (connection_active=false), utilisation de SQLite');
                        $this->ensureSqliteConfig();

                        return;
                    }

                    // Vérifier que les paramètres MySQL requis sont présents
                    if (empty($config['database']) || empty($config['username'])) {
                        // Configuration MySQL incomplète, utiliser SQLite par défaut
                        \Log::warning('Configuration MySQL incomplète dans database_config.json, utilisation de SQLite par défaut');
                        $this->ensureSqliteConfig();

                        return;
                    }

                    // Tester la connexion MySQL avant de l'utiliser
                    try {
                        $connectionConfig = $this->buildConnectionConfig($config);
                        config(['database.connections.mysql_test' => $connectionConfig]);

                        // Tester la connexion
                        DB::connection('mysql_test')->getPdo();

                        // Si la connexion réussit, utiliser MySQL
                        config(['database.default' => 'mysql']);
                        config(['database.connections.mysql' => $connectionConfig]);
                        DB::purge('mysql_test');
                        DB::purge('mysql');

                        \Log::info('Connexion MySQL réussie, utilisation de MySQL');

                        return;
                    } catch (\Exception $e) {
                        // Si la connexion échoue, utiliser SQLite par défaut
                        \Log::warning('Erreur de connexion MySQL: '.$e->getMessage().' - Basculement vers SQLite');
                        DB::purge('mysql_test');
                        $this->ensureSqliteConfig();

                        return;
                    }
                }
            } else {
                // Si le fichier n'existe pas ou le type est SQLite, s'assurer que SQLite est utilisé
                $this->ensureSqliteConfig();
            }
        } catch (\Exception $e) {
            // En cas d'erreur, utiliser la configuration par défaut (SQLite)
            // Ne pas bloquer le démarrage de l'application
            \Log::warning('Erreur lors du chargement de la configuration de base de données: '.$e->getMessage());

            // S'assurer que SQLite est utilisé en cas d'erreur
            $this->ensureSqliteConfig();
        }
    }

    /**
     * S'assurer que SQLite est configuré et que le fichier existe
     */
    private function ensureSqliteConfig(): void
    {
        // Chemin stable et inscriptible : dossier de données utilisateur en
        // production NativePHP (jamais Program Files, qui est en lecture seule).
        $sqlitePath = app(SqliteDatabaseManager::class)->path();

        if (! file_exists($sqlitePath)) {
            // Créer le fichier SQLite vide si il n'existe pas
            @touch($sqlitePath);
            \Log::info('Fichier database.sqlite créé automatiquement');
        }

        // S'assurer que SQLite est la connexion par défaut avec le bon chemin
        $sqliteConfig = [
            'driver' => 'sqlite',
            'database' => $sqlitePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
        ];

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite' => $sqliteConfig]);

        // Purger les connexions existantes pour forcer la reconnection
        DB::purge('sqlite');

        \Log::debug('SQLite configuré', [
            'path' => $sqlitePath,
            'exists' => file_exists($sqlitePath),
        ]);
    }

    /**
     * Prépare la base SQLite persistante au démarrage de l'application desktop.
     *
     * Principe simple :
     * - la base existe déjà : on ne touche à rien, NativePHP appliquera les
     *   nouvelles migrations (`migrate --force`) ;
     * - aucune base : on copie `database/install.sqlite`, livrée avec le build,
     *   qui contient déjà toutes les migrations et les seeders.
     *
     * Aucune sauvegarde ni seed au démarrage : sous Windows, tout travail lourd
     * au boot se transforme en écran de lancement infini.
     */
    private function prepareDatabase(): void
    {
        if (! config('nativephp-internal.running')) {
            return;
        }

        if (config('database.default') !== 'sqlite') {
            return;
        }

        $manager = app(SqliteDatabaseManager::class);
        $databasePath = (string) config('database.connections.sqlite.database');

        if ($databasePath === '') {
            return;
        }

        $manager->adoptLegacy($databasePath);
    }

    /** Le pilote PDO MySQL est-il disponible dans ce binaire PHP ? */
    protected function mysqlDriverAvailable(): bool
    {
        return extension_loaded('pdo_mysql');
    }

    /**
     * Construire la configuration de connexion Laravel
     */
    private function buildConnectionConfig(array $config): array
    {
        if ($config['type'] === 'sqlite') {
            return [
                'driver' => 'sqlite',
                'database' => app(SqliteDatabaseManager::class)->path(),
                'prefix' => '',
                'foreign_key_constraints' => true,
            ];
        }

        // Le mot de passe est déjà déchiffré par getConfig() dans DatabaseConfigService
        // Pas besoin de le déchiffrer à nouveau
        $password = $config['password'] ?? '';

        return [
            'driver' => 'mysql',
            'host' => $config['host'] ?? config('database.connections.mysql.host', '127.0.0.1'),
            'port' => $config['port'] ?? config('database.connections.mysql.port', 3306),
            'database' => $config['database'] ?? config('database.connections.mysql.database', ''),
            'username' => $config['username'] ?? config('database.connections.mysql.username', ''),
            'password' => $password !== '' ? $password : config('database.connections.mysql.password', ''),
            'charset' => $config['charset'] ?? 'utf8mb4',
            'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            // Ne jamais bloquer le démarrage si le serveur MySQL est injoignable
            // (réseau filtré, VPN, machine distante éteinte...).
            'options' => extension_loaded('pdo_mysql') ? [
                \PDO::ATTR_TIMEOUT => 3,
            ] : [],
        ];
    }
}
