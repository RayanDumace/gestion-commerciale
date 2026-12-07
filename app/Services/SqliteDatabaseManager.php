<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Gère l'emplacement et la sauvegarde de la base SQLite de l'application desktop.
 *
 * En production NativePHP, la base doit vivre dans le dossier de données
 * utilisateur (NATIVEPHP_DATABASE_PATH), jamais dans le dossier d'installation :
 * une mise à jour remplace ce dernier et détruirait les données.
 */
class SqliteDatabaseManager
{
    private const BACKUP_KEEP = 3;

    /**
     * Retourne le chemin inscriptible et stable de la base SQLite.
     */
    public function path(): string
    {
        if (config('nativephp-internal.running')) {
            $nativePath = $this->writablePath($this->nativePath());

            if ($nativePath !== null) {
                return $nativePath;
            }
        }

        $configured = $this->writablePath(config('database.connections.sqlite.database'));

        if ($configured !== null) {
            return $configured;
        }

        $localDatabase = $this->writablePath(database_path('database.sqlite'));

        if ($localDatabase !== null) {
            return $localDatabase;
        }

        $fallbackDir = storage_path('app');

        if (! is_dir($fallbackDir)) {
            @mkdir($fallbackDir, 0755, true);
        }

        return storage_path('app/database.sqlite');
    }

    /**
     * Chemin de la base utilisé par NativePHP lui-même.
     *
     * En développement NativePHP utilise database/nativephp.sqlite ; en
     * production il utilise NATIVEPHP_DATABASE_PATH (dossier utilisateur).
     */
    private function nativePath(): string
    {
        if (config('app.debug')) {
            return database_path('nativephp.sqlite');
        }

        return (string) config('nativephp-internal.database_path');
    }

    /**
     * Récupère une base existante laissée par une ancienne version.
     *
     * L'ancienne version pouvait stocker la base dans le dossier d'installation.
     * Si le fichier a survécu à la mise à jour, on le copie vers l'emplacement
     * stable avant toute migration.
     *
     * @param  array<int, string>|null  $candidates
     */
    public function adoptLegacy(string $target, ?array $candidates = null): void
    {
        if ($this->hasDatabaseContent($target)) {
            return;
        }

        // Priorité au dossier utilisateur : c'est là que l'ancienne version
        // écrivait réellement sa base (storage/app/database.sqlite). Le fichier
        // éventuellement présent dans le bundle d'installation est souvent une
        // base de développement obsolète et ne doit pas écraser les données.
        $candidates ??= [
            storage_path('app/database.sqlite'),
            database_path('database.sqlite'),
            database_path('nativephp.sqlite'),
            // Base livrée avec le build : déjà migrée et seedée.
            database_path('install.sqlite'),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === $target) {
                continue;
            }

            if (! is_file($candidate) || filesize($candidate) === 0) {
                continue;
            }

            if (! $this->copyWithSidecars($candidate, $target)) {
                continue;
            }

            Log::info('Base SQLite récupérée depuis un ancien emplacement', [
                'from' => $candidate,
                'to' => $target,
            ]);

            return;
        }
    }

    /**
     * Fichier témoin indiquant qu'un seed d'installation doit être exécuté.
     */
    public function seedingMarkerPath(string $databasePath): string
    {
        return dirname($databasePath).DIRECTORY_SEPARATOR.'.needs-seed';
    }

    public function markNeedsSeeding(string $databasePath): void
    {
        $directory = dirname($databasePath);

        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        @file_put_contents($this->seedingMarkerPath($databasePath), now()->toIso8601String());
    }

    public function needsSeeding(string $databasePath): bool
    {
        return file_exists($this->seedingMarkerPath($databasePath));
    }

    public function clearSeedingMarker(string $databasePath): void
    {
        @unlink($this->seedingMarkerPath($databasePath));
    }

    /**
     * Sauvegarde la base une seule fois par version applicative, avant migration.
     */
    public function backupForVersion(string $databasePath, string $version, ?string $backupDir = null): ?string
    {
        if (! config('nativephp-internal.running')) {
            return null;
        }

        $backupDir ??= dirname($databasePath).DIRECTORY_SEPARATOR.'backups';

        if (! is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }

        $safeVersion = preg_replace('/[^0-9A-Za-z._-]/', '_', $version) ?: 'unknown';
        $marker = $backupDir.DIRECTORY_SEPARATOR.'.migrated_'.$safeVersion;

        if (file_exists($marker)) {
            return null;
        }

        if (! is_file($databasePath) || filesize($databasePath) === 0) {
            @file_put_contents($marker, now()->toIso8601String());

            return null;
        }

        $destination = $backupDir.DIRECTORY_SEPARATOR.'database-'.$safeVersion.'-'.now()->format('Ymd_His').'.sqlite';

        if (! $this->copyWithSidecars($databasePath, $destination)) {
            Log::warning('Sauvegarde de la base SQLite impossible avant migration', [
                'database' => $databasePath,
                'destination' => $destination,
            ]);

            return null;
        }

        @file_put_contents($marker, now()->toIso8601String());
        $this->pruneBackups($backupDir);

        Log::info('Base SQLite sauvegardée avant migration', [
            'version' => $version,
            'backup' => $destination,
        ]);

        return $destination;
    }

    /**
     * Détermine si une base SQLite contient déjà un schéma ou des données.
     *
     * NativePHP peut créer un fichier SQLite vide mais valide (4 Ko après un
     * PRAGMA). La taille du fichier ne suffit donc pas : on inspecte les tables.
     */
    private function hasDatabaseContent(string $path): bool
    {
        if (! is_file($path) || filesize($path) === 0) {
            return false;
        }

        try {
            $pdo = new PDO('sqlite:'.$path);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")
                ->fetchAll(PDO::FETCH_COLUMN);
        } catch (\Throwable) {
            // En cas de doute, ne jamais écraser le fichier existant.
            return filesize($path) > 4096;
        }

        $systemTables = [
            'migrations',
            'jobs',
            'job_batches',
            'failed_jobs',
            'cache',
            'cache_locks',
            'sessions',
            'password_reset_tokens',
        ];

        if (array_diff($tables, $systemTables) !== []) {
            return true;
        }

        if (in_array('migrations', $tables, true)) {
            try {
                return (int) $pdo->query('SELECT COUNT(*) FROM migrations')->fetchColumn() > 0;
            } catch (\Throwable) {
                return true;
            }
        }

        return false;
    }

    /**
     * Copie une base SQLite et ses fichiers WAL/SHM associés.
     */
    private function copyWithSidecars(string $source, string $destination): bool
    {
        $directory = dirname($destination);

        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        // Supprimer d'éventuels WAL/SHM de la base vide cible avant de la remplacer.
        @unlink($destination.'-wal');
        @unlink($destination.'-shm');

        if (! @copy($source, $destination)) {
            return false;
        }

        foreach (['-wal', '-shm'] as $suffix) {
            if (file_exists($source.$suffix)) {
                @copy($source.$suffix, $destination.$suffix);
            }
        }

        return true;
    }

    /**
     * Ne conserve que les dernières sauvegardes.
     */
    private function pruneBackups(string $backupDir): void
    {
        $backups = glob($backupDir.DIRECTORY_SEPARATOR.'database-*.sqlite') ?: [];

        if (count($backups) <= self::BACKUP_KEEP) {
            return;
        }

        sort($backups);

        foreach (array_slice($backups, 0, count($backups) - self::BACKUP_KEEP) as $backup) {
            @unlink($backup);
            @unlink($backup.'-wal');
            @unlink($backup.'-shm');
        }
    }

    /**
     * Vérifie qu'un chemin est absolu, inscriptible et sur un dossier utilisable.
     */
    private function writablePath(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '' || $path === ':memory:') {
            return null;
        }

        if (! $this->isAbsolute($path)) {
            return null;
        }

        if (file_exists($path)) {
            return is_writable($path) ? $path : null;
        }

        $directory = dirname($path);

        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        return (is_dir($directory) && is_writable($directory)) ? $path : null;
    }

    /**
     * Vérifie un chemin absolu Unix, Windows (C:\...) ou UNC (\\serveur\...).
     */
    private function isAbsolute(string $path): bool
    {
        return preg_match('#^(?:[A-Za-z]:[\\\\/]|\\\\\\\\|/)#', $path) === 1;
    }
}
