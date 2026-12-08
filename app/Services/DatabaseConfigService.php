<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DatabaseConfigService
{
    private string $configPath;

    public function __construct()
    {
        // Stocker le fichier de config dans storage/app (hors web root pour sécurité)
        $this->configPath = storage_path('app/database_config.json');
    }

    /**
     * Obtenir la configuration actuelle de la base de données
     */
    public function getConfig(): array
    {
        if (! file_exists($this->configPath)) {
            return $this->getDefaultConfig();
        }

        try {
            // Vérifier les permissions de lecture
            if (! is_readable($this->configPath)) {
                Log::warning('Le fichier de configuration n\'est pas accessible en lecture: '.$this->configPath);

                return $this->getDefaultConfig();
            }

            $content = file_get_contents($this->configPath);

            if ($content === false) {
                Log::warning('Impossible de lire le fichier de configuration: '.$this->configPath);

                return $this->getDefaultConfig();
            }

            $config = json_decode($content, true);

            if (! $config || ! is_array($config)) {
                Log::warning('Le fichier de configuration contient des données invalides: '.$this->configPath);

                return $this->getDefaultConfig();
            }

            // Décrypter le mot de passe si présent
            if (isset($config['password']) && ! empty($config['password'])) {
                try {
                    $config['password'] = Crypt::decryptString($config['password']);
                } catch (Exception $e) {
                    Log::warning('Erreur lors du décryptage du mot de passe: '.$e->getMessage());
                    $config['password'] = '';
                }
            } else {
                // Si le mot de passe est null ou vide, mettre une chaîne vide
                $config['password'] = '';
            }

            // S'assurer que connection_active est toujours défini (par défaut false)
            if (! isset($config['connection_active'])) {
                $config['connection_active'] = false;
            }

            $syncMode = $config['sync_mode'] ?? 'manual';
            $config['sync_mode'] = in_array($syncMode, ['manual', 'automatic'], true) ? $syncMode : 'manual';
            $config['sync_interval_minutes'] = max(5, min(1440, (int) ($config['sync_interval_minutes'] ?? 30)));

            $config['sync_remote_url'] = isset($config['sync_remote_url']) ? (string) $config['sync_remote_url'] : '';
            $config['sync_remote_app_id'] = isset($config['sync_remote_app_id']) ? (string) $config['sync_remote_app_id'] : '';

            $syncScopeMode = $config['sync_scope_mode'] ?? 'all';
            $config['sync_scope_mode'] = in_array($syncScopeMode, ['all', 'selected'], true)
                ? (string) $syncScopeMode
                : 'all';
            $config['sync_agence_uuids'] = $this->normalizeUuidList($config['sync_agence_uuids'] ?? []);
            if ($config['sync_scope_mode'] === 'selected' && $config['sync_agence_uuids'] === []) {
                $config['sync_scope_mode'] = 'all';
            }

            if (isset($config['sync_remote_token']) && ! empty($config['sync_remote_token'])) {
                try {
                    $config['sync_remote_token'] = Crypt::decryptString($config['sync_remote_token']);
                } catch (Exception $e) {
                    Log::warning('Erreur lors du décryptage du token de synchronisation: '.$e->getMessage());
                    $config['sync_remote_token'] = '';
                }
            } else {
                $config['sync_remote_token'] = '';
            }

            return $config;
        } catch (Exception $e) {
            Log::error('Erreur lors de la lecture de la configuration: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->getDefaultConfig();
        }
    }

    /**
     * Sauvegarder la configuration de la base de données
     *
     * @param  array  $config  Configuration à sauvegarder
     * @param  bool  $activate  Si true, activer la connexion (utilisé par switchToOnline)
     */
    public function saveConfig(array $config, bool $activate = false): bool
    {
        try {
            // S'assurer que le répertoire existe
            $configDir = dirname($this->configPath);
            if (! is_dir($configDir)) {
                if (! mkdir($configDir, 0755, true)) {
                    throw new Exception('Impossible de créer le répertoire de configuration: '.$configDir);
                }
            }

            // Vérifier les permissions d'écriture
            if (file_exists($this->configPath) && ! is_writable($this->configPath)) {
                throw new Exception('Le fichier de configuration n\'est pas accessible en écriture: '.$this->configPath);
            }

            if (! is_writable($configDir)) {
                throw new Exception('Le répertoire de configuration n\'est pas accessible en écriture: '.$configDir);
            }

            // Préserver les paramètres de sync si non fournis explicitement
            if (file_exists($this->configPath)) {
                $existingContentForSync = file_get_contents($this->configPath);
                $existingDataForSync = json_decode($existingContentForSync, true);
                if (is_array($existingDataForSync)) {
                    foreach (['sync_mode', 'sync_interval_minutes', 'sync_remote_url', 'sync_remote_app_id', 'sync_remote_token', 'sync_scope_mode', 'sync_agence_uuids'] as $syncKey) {
                        if (! array_key_exists($syncKey, $config) && array_key_exists($syncKey, $existingDataForSync)) {
                            $config[$syncKey] = $existingDataForSync[$syncKey];
                        }
                    }
                }
            }

            // Valider les données
            $validated = $this->validateConfig($config);

            // Si on passe en SQLite, conserver toutes les valeurs MySQL existantes
            if ($validated['type'] === 'sqlite' && file_exists($this->configPath)) {
                $existingContent = file_get_contents($this->configPath);
                $existingData = json_decode($existingContent, true);

                // Si des valeurs MySQL existent, les conserver même en mode SQLite
                if (isset($existingData['host']) && ! empty($existingData['host'])) {
                    $validated['host'] = $existingData['host'];
                }
                if (isset($existingData['port']) && ! empty($existingData['port'])) {
                    $validated['port'] = $existingData['port'];
                }
                if (isset($existingData['database']) && ! empty($existingData['database'])) {
                    $validated['database'] = $existingData['database'];
                }
                if (isset($existingData['username']) && ! empty($existingData['username'])) {
                    $validated['username'] = $existingData['username'];
                }
            }

            // Gérer le mot de passe
            // - clé absente ou valeur null : conserver l'ancien mot de passe
            // - chaîne vide : effacer explicitement le mot de passe
            // - valeur non vide : chiffrer et enregistrer le nouveau mot de passe
            $existingPassword = null;
            $existingSyncRemoteToken = null;
            if (file_exists($this->configPath)) {
                $existingContent = file_get_contents($this->configPath);
                $existingData = json_decode($existingContent, true);
                if (is_array($existingData) && ! empty($existingData['password'])) {
                    $existingPassword = $existingData['password'];
                }
                if (is_array($existingData) && ! empty($existingData['sync_remote_token'])) {
                    $existingSyncRemoteToken = $existingData['sync_remote_token'];
                }
            }

            if (array_key_exists('password', $config)) {
                $passwordValue = $config['password'];
                if ($passwordValue === null) {
                    $validated['password'] = $existingPassword;
                } elseif ($passwordValue === '') {
                    $validated['password'] = null;
                } else {
                    $validated['password'] = Crypt::encryptString((string) $passwordValue);
                }
            } else {
                $validated['password'] = $existingPassword;
            }

            if (array_key_exists('sync_remote_token', $config)) {
                $tokenValue = $config['sync_remote_token'];
                if ($tokenValue === null) {
                    $validated['sync_remote_token'] = $existingSyncRemoteToken;
                } elseif ($tokenValue === '') {
                    $validated['sync_remote_token'] = null;
                } else {
                    $validated['sync_remote_token'] = Crypt::encryptString((string) $tokenValue);
                }
            } else {
                $validated['sync_remote_token'] = $existingSyncRemoteToken;
            }

            // Ajouter la date de mise à jour
            $validated['updated_at'] = now()->toIso8601String();

            // Gérer le flag connection_active
            // IMPORTANT: Toujours lire l'état actuel AVANT de décider quoi faire
            $existingConnectionActive = false;
            if (file_exists($this->configPath)) {
                $existingContent = file_get_contents($this->configPath);
                $existingData = json_decode($existingContent, true);
                $existingConnectionActive = $existingData['connection_active'] ?? false;
            }

            if ($activate) {
                // Si on demande explicitement l'activation, mettre à true
                $validated['connection_active'] = true;
                Log::info('Activation de la connexion demandée, connection_active mis à true', [
                    'ancien_etat' => $existingConnectionActive,
                    'nouvel_etat' => true,
                ]);
            } else {
                // Sinon, NE PAS activer la connexion automatiquement
                // MAIS NE JAMAIS DÉSACTIVER si elle est déjà activée (sauf changement de type vers SQLite)
                if (file_exists($this->configPath)) {
                    $existingContent = file_get_contents($this->configPath);
                    $existingData = json_decode($existingContent, true);

                    $existingType = $existingData['type'] ?? 'sqlite';
                    $existingConnectionActive = $existingData['connection_active'] ?? false;
                    $newType = $validated['type'] ?? 'sqlite';

                    Log::info('Gestion connection_active - État actuel:', [
                        'existing_type' => $existingType,
                        'existing_connection_active' => $existingConnectionActive,
                        'new_type' => $newType,
                        'activate_param' => $activate,
                    ]);

                    // Si on passe en SQLite, désactiver la connexion
                    if ($newType === 'sqlite') {
                        $validated['connection_active'] = false;
                        Log::info('Passage en SQLite, connection_active mis à false');
                    }
                    // Si le type ne change pas (reste MySQL), CONSERVER l'état actuel (ne pas désactiver si déjà activé)
                    elseif ($existingType === 'mysql' && $newType === 'mysql') {
                        // PROTECTION: Ne JAMAIS désactiver si déjà activé (sauf si on passe explicitement en SQLite)
                        // Si connection_active était true, le garder à true
                        if ($existingConnectionActive === true) {
                            $validated['connection_active'] = true;
                            Log::info('Type MySQL inchangé - PROTECTION: connection_active était true, conservé à true');
                        } else {
                            // Si c'était false, le garder à false
                            $validated['connection_active'] = false;
                            Log::info('Type MySQL inchangé, conservation de connection_active:', ['connection_active' => $validated['connection_active']]);
                        }
                    }
                    // Si on passe de SQLite à MySQL, ne pas activer automatiquement
                    elseif ($existingType === 'sqlite' && $newType === 'mysql') {
                        $validated['connection_active'] = false;
                        Log::info('Passage de SQLite à MySQL, connection_active mis à false (activation manuelle requise)');
                    }
                    // Cas par défaut
                    else {
                        $validated['connection_active'] = false;
                        Log::warning('Cas par défaut - connection_active mis à false', [
                            'existing_type' => $existingType,
                            'new_type' => $newType,
                        ]);
                    }
                } else {
                    // Première sauvegarde : ne pas activer
                    $validated['connection_active'] = false;
                    Log::info('Première sauvegarde, connection_active mis à false');
                }
            }

            // Sauvegarder dans le fichier JSON
            $json = json_encode($validated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            // Vérifier que connection_active est bien dans le JSON
            $decodedCheck = json_decode($json, true);
            Log::info('Vérification avant sauvegarde - connection_active dans JSON:', ['connection_active' => $decodedCheck['connection_active'] ?? 'NON TROUVÉ']);

            $result = file_put_contents($this->configPath, $json, LOCK_EX);

            if ($result === false) {
                throw new Exception('Impossible d\'écrire dans le fichier de configuration');
            }

            // Vérifier que le fichier a bien été écrit avec le bon flag
            $verifyContent = file_get_contents($this->configPath);
            $verifyData = json_decode($verifyContent, true);
            Log::info('Vérification après sauvegarde - connection_active dans fichier:', ['connection_active' => $verifyData['connection_active'] ?? 'NON TROUVÉ']);

            Log::info('Configuration sauvegardée dans: '.$this->configPath);
            Log::info('Contenu sauvegardé:', $validated);
            Log::info('Flag connection_active dans validated:', ['connection_active' => $validated['connection_active'] ?? 'non défini']);

            // Si on active la connexion, mettre à jour la configuration Laravel immédiatement
            if ($activate && ($validated['type'] ?? 'sqlite') === 'mysql') {
                // Relire la config pour avoir le mot de passe déchiffré
                $configToActivate = $this->getConfig();
                $this->updateLaravelConfig($configToActivate);
                Log::info('Connexion MySQL activée immédiatement après sauvegarde');
            }

            return true;
        } catch (Exception $e) {
            Log::error('Erreur lors de la sauvegarde de la configuration: '.$e->getMessage());
            throw $e;
        }
    }

    /**
     * Tester la connexion à la base de données
     *
     * @param  array  $config  Configuration à tester
     * @param  bool  $strict  Si true, ne pas utiliser de valeurs par défaut (pour switchToOnline)
     */
    public function testConnection(array $config, bool $strict = false): array
    {
        try {
            // Si le mot de passe n'est pas défini dans la requête (null), utiliser le mot de passe sauvegardé
            // Mais si c'est une chaîne vide explicite (''), utiliser une chaîne vide pour le test
            if (! isset($config['password'])) {
                // Le champ password n'a pas été envoyé - utiliser le mot de passe sauvegardé
                $savedConfig = $this->getConfig();
                if (isset($savedConfig['password']) && $savedConfig['password'] !== null && $savedConfig['password'] !== '') {
                    $config['password'] = $savedConfig['password'];
                } else {
                    $config['password'] = '';
                }
            } else {
                // Le champ password a été envoyé - utiliser la valeur (peut être une chaîne vide)
                // Si c'est null, utiliser le mot de passe sauvegardé
                if ($config['password'] === null) {
                    $savedConfig = $this->getConfig();
                    if (isset($savedConfig['password']) && $savedConfig['password'] !== null && $savedConfig['password'] !== '') {
                        $config['password'] = $savedConfig['password'];
                    } else {
                        $config['password'] = '';
                    }
                }
                // Si c'est une chaîne vide, la garder telle quelle
            }

            // Valider la configuration (avec ou sans valeurs par défaut selon $strict)
            $validated = $strict ? $this->validateConfigStrict($config) : $this->validateConfig($config);

            // Créer une connexion temporaire pour tester
            $connectionName = 'test_'.uniqid();
            $connectionConfig = $this->buildConnectionConfig($validated);

            config(["database.connections.{$connectionName}" => $connectionConfig]);

            // Tester la connexion
            DB::connection($connectionName)->getPdo();

            // Nettoyer la connexion temporaire
            DB::purge($connectionName);

            return [
                'success' => true,
                'message' => 'Connexion réussie à la base de données MySQL',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur de connexion: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Valider la configuration
     */
    private function validateConfig(array $config): array
    {
        $type = $config['type'] ?? 'sqlite';

        $syncMode = $config['sync_mode'] ?? 'manual';

        $scopeMode = $config['sync_scope_mode'] ?? 'all';
        $scopeMode = in_array($scopeMode, ['all', 'selected'], true) ? (string) $scopeMode : 'all';
        $scopeAgenceUuids = $this->normalizeUuidList($config['sync_agence_uuids'] ?? []);
        if ($scopeMode === 'selected' && $scopeAgenceUuids === []) {
            $scopeMode = 'all';
        }

        $validated = [
            'type' => $type,
            'host' => $config['host'] ?? ($type === 'mysql' ? '127.0.0.1' : null),
            'port' => isset($config['port']) && $config['port'] !== null ? (int) $config['port'] : ($type === 'mysql' ? 3306 : null),
            'database' => $config['database'] ?? ($type === 'mysql' ? '' : null),
            'username' => $config['username'] ?? ($type === 'mysql' ? '' : null),
            'password' => $config['password'] ?? null,
            'charset' => $config['charset'] ?? 'utf8mb4',
            'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci',
            'sync_mode' => in_array($syncMode, ['manual', 'automatic'], true) ? $syncMode : 'manual',
            'sync_interval_minutes' => max(5, min(1440, (int) ($config['sync_interval_minutes'] ?? 30))),
            'sync_remote_url' => trim((string) ($config['sync_remote_url'] ?? '')),
            'sync_remote_token' => $config['sync_remote_token'] ?? null,
            'sync_remote_app_id' => trim((string) ($config['sync_remote_app_id'] ?? '')),
            'sync_scope_mode' => $scopeMode,
            'sync_agence_uuids' => $scopeAgenceUuids,
        ];

        // Pour SQLite, on garde les valeurs MySQL dans le fichier pour les réutiliser plus tard
        // On ne les supprime pas, on change juste le type
        // Les valeurs MySQL restent sauvegardées même en mode SQLite

        // Validation spécifique pour MySQL
        if ($validated['type'] === 'mysql') {
            if (empty($validated['database'])) {
                throw new Exception('Le nom de la base de données est requis pour MySQL');
            }
            if (empty($validated['username'])) {
                throw new Exception('Le nom d\'utilisateur est requis pour MySQL');
            }
        }

        return $validated;
    }

    /**
     * Valider la configuration de manière stricte (sans valeurs par défaut)
     * Utilisé pour switchToOnline pour éviter d'utiliser des valeurs par défaut incorrectes
     */
    private function validateConfigStrict(array $config): array
    {
        $type = $config['type'] ?? 'sqlite';

        // Ne pas utiliser de valeurs par défaut - utiliser uniquement les valeurs explicitement fournies
        $syncMode = $config['sync_mode'] ?? 'manual';
        $scopeMode = $config['sync_scope_mode'] ?? 'all';
        $scopeMode = in_array($scopeMode, ['all', 'selected'], true) ? (string) $scopeMode : 'all';
        $scopeAgenceUuids = $this->normalizeUuidList($config['sync_agence_uuids'] ?? []);
        if ($scopeMode === 'selected' && $scopeAgenceUuids === []) {
            $scopeMode = 'all';
        }

        $validated = [
            'type' => $type,
            'host' => $config['host'] ?? null,
            'port' => isset($config['port']) && $config['port'] !== null ? (int) $config['port'] : null,
            'database' => $config['database'] ?? null,
            'username' => $config['username'] ?? null,
            'password' => $config['password'] ?? null,
            'charset' => $config['charset'] ?? 'utf8mb4', // Charset peut avoir une valeur par défaut
            'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci', // Collation peut avoir une valeur par défaut
            'sync_mode' => in_array($syncMode, ['manual', 'automatic'], true) ? $syncMode : 'manual',
            'sync_interval_minutes' => max(5, min(1440, (int) ($config['sync_interval_minutes'] ?? 30))),
            'sync_remote_url' => trim((string) ($config['sync_remote_url'] ?? '')),
            'sync_remote_token' => $config['sync_remote_token'] ?? null,
            'sync_remote_app_id' => trim((string) ($config['sync_remote_app_id'] ?? '')),
            'sync_scope_mode' => $scopeMode,
            'sync_agence_uuids' => $scopeAgenceUuids,
        ];

        // Validation stricte pour MySQL - les valeurs critiques ne doivent pas être vides
        if ($validated['type'] === 'mysql') {
            if (empty($validated['host'])) {
                throw new Exception('Le host MySQL est requis et ne peut pas être vide');
            }
            if (empty($validated['database'])) {
                throw new Exception('Le nom de la base de données est requis pour MySQL');
            }
            if (empty($validated['username'])) {
                throw new Exception('Le nom d\'utilisateur est requis pour MySQL');
            }
            // Port par défaut uniquement si vraiment nécessaire (mais on préfère utiliser celui fourni)
            if ($validated['port'] === null) {
                $validated['port'] = 3306; // Port par défaut MySQL seulement si vraiment absent
            }
        }

        return $validated;
    }

    /**
     * Construire la configuration de connexion Laravel
     */
    private function buildConnectionConfig(array $config): array
    {
        if ($config['type'] === 'sqlite') {
            return [
                'driver' => 'sqlite',
                'database' => $this->resolveSqlitePath(),
                'prefix' => '',
                'foreign_key_constraints' => true,
            ];
        }

        return [
            'driver' => 'mysql',
            'host' => $config['host'],
            'port' => $config['port'],
            'database' => $config['database'],
            'username' => $config['username'],
            'password' => $config['password'] ?? '', // Permettre un mot de passe vide
            'charset' => $config['charset'],
            'collation' => $config['collation'],
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? [
                \PDO::ATTR_TIMEOUT => 3,
            ] : [],
        ];
    }

    /**
     * Mettre à jour la configuration Laravel dynamiquement
     */
    private function updateLaravelConfig(array $config): void
    {
        $connectionConfig = $this->buildConnectionConfig($config);

        // Mettre à jour la connexion par défaut
        config(['database.default' => $config['type']]);
        config(["database.connections.{$config['type']}" => $connectionConfig]);

        // Purger les connexions existantes pour forcer la reconnection
        DB::purge($config['type']);
    }

    /**
     * Activer la connexion (utilisé par switchToOnline)
     * Charge la configuration sauvegardée et active la connexion
     */
    public function activateConnection(): void
    {
        // Mettre à jour le flag connection_active dans le fichier JSON AVANT de lire la config
        if (file_exists($this->configPath)) {
            $content = file_get_contents($this->configPath);
            $savedConfig = json_decode($content, true);
            if ($savedConfig) {
                $savedConfig['connection_active'] = true;
                $json = json_encode($savedConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                file_put_contents($this->configPath, $json, LOCK_EX);
            }
        }

        // Maintenant lire la config mise à jour
        $config = $this->getConfig();

        // Vérifier que le type est bien MySQL
        if (($config['type'] ?? 'sqlite') !== 'mysql') {
            Log::warning('Tentative d\'activation de MySQL mais le type dans la config est: '.($config['type'] ?? 'sqlite'));

            return;
        }

        $this->updateLaravelConfig($config);

        Log::info('Connexion MySQL activée avec succès');
    }

    /**
     * Désactiver la connexion MySQL (utilisé par switchToOffline)
     */
    public function deactivateConnection(): void
    {
        // Mettre à jour le flag connection_active dans le fichier JSON
        if (file_exists($this->configPath)) {
            $content = file_get_contents($this->configPath);
            $savedConfig = json_decode($content, true);
            if ($savedConfig) {
                $savedConfig['connection_active'] = false;
                $json = json_encode($savedConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                file_put_contents($this->configPath, $json, LOCK_EX);
            }
        }

        // S'assurer que SQLite est utilisé
        $sqliteConfig = [
            'type' => 'sqlite',
            'connection_active' => false,
        ];
        $this->updateLaravelConfig($sqliteConfig);
    }

    /**
     * Résout un chemin SQLite inscriptible (important pour l'app desktop empaquetée).
     *
     * En production NativePHP, la base vit dans le dossier de données utilisateur
     * afin de survivre aux mises à jour de l'application.
     */
    public function resolveSqlitePath(): string
    {
        return app(SqliteDatabaseManager::class)->path();
    }

    /**
     * @return array<int, string>
     */
    private function normalizeUuidList(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        $uuids = [];
        foreach ($value as $item) {
            if (! is_string($item)) {
                continue;
            }
            $uuid = trim($item);
            if ($uuid === '' || ! preg_match('/^[0-9a-fA-F-]{36}$/', $uuid)) {
                continue;
            }
            $uuids[strtolower($uuid)] = strtolower($uuid);
        }

        return array_values($uuids);
    }

    private function getDefaultConfig(): array
    {
        return [
            'type' => 'sqlite',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => '',
            'username' => '',
            'password' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'connection_active' => false,
            'sync_mode' => 'manual',
            'sync_interval_minutes' => 30,
            'sync_remote_url' => '',
            'sync_remote_token' => '',
            'sync_remote_app_id' => '',
            'sync_scope_mode' => 'all',
            'sync_agence_uuids' => [],
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Obtenir le type de base de données actuel (depuis le JSON)
     */
    public function getCurrentType(): string
    {
        $config = $this->getConfig();

        return $config['type'] ?? 'sqlite';
    }

    /**
     * Obtenir le type de connexion réellement utilisé par Laravel
     * (peut différer du JSON si la connexion MySQL a échoué)
     */
    public function getActualConnectionType(): string
    {
        // Récupérer la connexion réellement utilisée par Laravel
        $actualConnection = config('database.default', 'sqlite');
        $configType = $this->getCurrentType();

        // Le type réel est MySQL seulement si :
        // 1. Le type dans le JSON est mysql ET
        // 2. La connexion par défaut est vraiment mysql (pas un fallback vers SQLite)
        if ($configType === 'mysql' && $actualConnection === 'mysql') {
            return 'mysql';
        }

        return 'sqlite';
    }
}
