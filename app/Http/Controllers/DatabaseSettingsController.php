<?php

namespace App\Http\Controllers;

use App\Models\SyncLog;
use App\Services\DatabaseConfigService;
use App\Services\DatabaseMigrationService;
use App\Services\Sync\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class DatabaseSettingsController extends Controller
{
    public function __construct(
        private DatabaseConfigService $configService,
        private DatabaseMigrationService $migrationService,
        private SyncService $syncService
    ) {
        $this->middleware('auth');
    }

    /**
     * Afficher la page de configuration de la base de données
     */
    public function index(): Response
    {
        $config = $this->configService->getConfig();

        // Vérifier si un mot de passe est sauvegardé (même s'il est vide)
        $hasPassword = isset($config['password']) && $config['password'] !== null && $config['password'] !== '';

        // Masquer le mot de passe avec des points s'il existe
        if ($hasPassword) {
            $config['password'] = str_repeat('•', 8);
            $config['has_password'] = true; // Indicateur que le mot de passe est sauvegardé
        } else {
            $config['password'] = '';
            $config['has_password'] = false;
        }

        return Inertia::render('viewsExSafe/ParametreReseau', [
            'config' => $config,
        ]);
    }

    /**
     * Obtenir la configuration actuelle
     */
    public function show(): JsonResponse
    {
        $config = $this->configService->getConfig();

        // Obtenir le type de connexion réellement utilisé par Laravel
        // (peut différer du JSON si la connexion MySQL a échoué)
        $actualConnectionType = $this->configService->getActualConnectionType();

        // Vérifier si un mot de passe est sauvegardé (même s'il est vide)
        $hasPassword = isset($config['password']) && $config['password'] !== null && $config['password'] !== '';

        // Masquer le mot de passe avec des points s'il existe
        if ($hasPassword) {
            $config['password'] = str_repeat('•', 8);
            $config['has_password'] = true; // Indicateur que le mot de passe est sauvegardé
        } else {
            $config['password'] = '';
            $config['has_password'] = false;
        }

        $hasSyncRemoteToken = isset($config['sync_remote_token']) && $config['sync_remote_token'] !== '';
        $config['sync_remote_token'] = '';
        $config['has_sync_remote_token'] = $hasSyncRemoteToken;

        // Remplacer le type du JSON par le type réel de connexion
        // Cela garantit que le frontend affiche le bon statut même si
        // la connexion MySQL a échoué et que Laravel utilise SQLite
        $config['type'] = $actualConnectionType;
        $config['config_type'] = $this->configService->getCurrentType(); // Type dans le JSON (pour info)
        $config['actual_type'] = $actualConnectionType; // Type réellement utilisé

        // Log pour déboguer
        \Log::info('Configuration retournée à l\'API:', [
            'config_type' => $config['config_type'],
            'actual_type' => $config['actual_type'],
            'type' => $config['type'],
        ]);

        return response()->json([
            'success' => true,
            'config' => $config,
        ]);
    }

    /**
     * Tester la connexion à la base de données
     */
    public function testConnection(Request $request): JsonResponse
    {
        $data = $request->all();

        // Nettoyer les valeurs null pour MySQL
        if ($data['type'] === 'mysql') {
            // Utiliser les valeurs par défaut si null
            if (empty($data['host'])) {
                $data['host'] = '127.0.0.1';
            }
            if (empty($data['port']) || $data['port'] === null) {
                $data['port'] = 3306;
            }
        }

        $validator = Validator::make($data, [
            'type' => 'required|in:sqlite,mysql',
            'host' => 'required_if:type,mysql|string|max:255',
            'port' => 'required_if:type,mysql|integer|min:1|max:65535',
            'database' => 'required_if:type,mysql|string|max:255',
            'username' => 'required_if:type,mysql|string|max:255',
            'password' => 'nullable|string|max:255',
            'charset' => 'nullable|string|max:50',
            'collation' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides: '.$validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->configService->testConnection($data);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Sauvegarder la configuration
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:sqlite,mysql',
            'host' => 'required_if:type,mysql|nullable|string|max:255',
            'port' => 'required_if:type,mysql|nullable|integer|min:1|max:65535',
            'database' => 'required_if:type,mysql|nullable|string|max:255',
            'username' => 'required_if:type,mysql|nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'charset' => 'nullable|string|max:50',
            'collation' => 'nullable|string|max:50',
            'sync_mode' => 'nullable|in:manual,automatic',
            'sync_interval_minutes' => 'nullable|integer|min:5|max:1440',
            'sync_scope_mode' => 'nullable|in:all,selected',
            'sync_agence_uuids' => 'nullable|array',
            'sync_agence_uuids.*' => 'string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Sauvegarder la configuration
            // Le test de connexion est fait côté frontend avant d'appeler cette méthode
            $this->configService->saveConfig($request->all());

            // Retourner la configuration avec le mot de passe masqué
            $savedConfig = $this->configService->getConfig();
            $hasPassword = isset($savedConfig['password']) && $savedConfig['password'] !== null && $savedConfig['password'] !== '';

            if ($hasPassword) {
                $savedConfig['password'] = str_repeat('•', 8);
                $savedConfig['has_password'] = true;
            } else {
                $savedConfig['password'] = '';
                $savedConfig['has_password'] = false;
            }

            // Obtenir le type de connexion réellement utilisé par Laravel
            // (peut différer du JSON si la connexion MySQL n'est pas activée)
            // Utiliser try-catch pour éviter les erreurs si la base de données n'est pas accessible
            try {
                $actualConnectionType = $this->configService->getActualConnectionType();
                $savedConfig['type'] = $actualConnectionType;
                $savedConfig['actual_type'] = $actualConnectionType;
            } catch (\Exception $e) {
                // Si on ne peut pas déterminer le type réel, utiliser celui de la config
                \Log::warning('Impossible de déterminer le type de connexion réel: '.$e->getMessage());
                $actualConnectionType = $savedConfig['type'] ?? 'sqlite';
                $savedConfig['type'] = $actualConnectionType;
                $savedConfig['actual_type'] = $actualConnectionType;
            }

            $savedConfig['config_type'] = $this->configService->getCurrentType(); // Type dans le JSON (pour info)

            return response()->json([
                'success' => true,
                'message' => 'Configuration sauvegardée avec succès',
                'config' => $savedConfig,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la sauvegarde de la configuration de la base de données: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la sauvegarde: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir le mot de passe déchiffré (pour affichage uniquement)
     */
    public function getPassword(): JsonResponse
    {
        try {
            $config = $this->configService->getConfig();

            // Retourner le mot de passe déchiffré s'il existe
            $password = $config['password'] ?? '';

            return response()->json([
                'success' => true,
                'password' => $password,
                'has_password' => ! empty($password),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du mot de passe: '.$e->getMessage(),
            ], 500);
        }
    }

    public function getSyncToken(): JsonResponse
    {
        try {
            $config = $this->configService->getConfig();
            $token = (string) ($config['sync_remote_token'] ?? '');
            if ($token === '') {
                $token = (string) config('sync.remote_token', '');
            }

            return response()->json([
                'success' => true,
                'token' => $token,
                'has_token' => $token !== '',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération de la clé: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Passer en ligne (MySQL) avec test de connexion
     */
    public function switchToOnline(Request $request): JsonResponse
    {
        try {
            // Récupérer la configuration actuelle
            $config = $this->configService->getConfig();

            // Vérifier si la connexion MySQL est RÉELLEMENT active (pas juste le type dans le JSON)
            $actualConnectionType = $this->configService->getActualConnectionType();
            $connectionActive = $config['connection_active'] ?? false;

            // Si MySQL est déjà activé ET la connexion est réellement utilisée, retourner un message
            if ($actualConnectionType === 'mysql' && $connectionActive === true) {
                return response()->json([
                    'success' => true,
                    'message' => 'Déjà en mode MySQL (En ligne)',
                ]);
            }

            // Si le type dans le JSON est mysql mais connection_active est false, on doit activer
            // (c'est le cas quand on a sauvegardé les paramètres mais pas encore activé)

            // Vérifier que les paramètres MySQL sont disponibles et complets (sans valeurs par défaut)
            // Ne pas utiliser de valeurs par défaut - les données doivent être explicitement configurées
            if (empty($config['host']) || $config['host'] === '127.0.0.1' && ! isset($config['host'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Les paramètres MySQL ne sont pas configurés. Veuillez d\'abord configurer et sauvegarder les paramètres MySQL (host, database, username).',
                ], 400);
            }

            if (empty($config['database'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le nom de la base de données MySQL n\'est pas configuré. Veuillez d\'abord configurer et sauvegarder les paramètres MySQL.',
                ], 400);
            }

            if (empty($config['username'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le nom d\'utilisateur MySQL n\'est pas configuré. Veuillez d\'abord configurer et sauvegarder les paramètres MySQL.',
                ], 400);
            }

            // S'assurer que nous utilisons uniquement les valeurs de la config, pas de valeurs par défaut
            // Créer un tableau strict avec uniquement les valeurs explicitement définies
            $strictConfig = [
                'type' => 'mysql',
                'host' => $config['host'],
                'port' => isset($config['port']) && $config['port'] !== null ? (int) $config['port'] : 3306,
                'database' => $config['database'],
                'username' => $config['username'],
                'password' => $config['password'] ?? '',
                'charset' => $config['charset'] ?? 'utf8mb4',
                'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci',
            ];

            // Tester la connexion avec la configuration stricte (sans valeurs par défaut automatiques)
            // Passer true pour $strict afin d'éviter d'utiliser des valeurs par défaut incorrectes
            $testResult = $this->configService->testConnection($strictConfig, true);

            if (! $testResult['success']) {
                // Si la connexion échoue, rester en mode SQLite
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de se connecter à la base de données MySQL. '.$testResult['message'].' Le système reste en mode hors ligne (SQLite).',
                ], 400);
            }

            // Si la connexion réussit, passer en mode MySQL
            $mysqlConfig = [
                'type' => 'mysql',
                'host' => $config['host'],
                'port' => $config['port'] ?? 3306,
                'database' => $config['database'],
                'username' => $config['username'],
                'password' => $config['password'], // Le mot de passe est déjà déchiffré dans getConfig()
                'charset' => $config['charset'] ?? 'utf8mb4',
                'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci',
            ];

            // Sauvegarder ET activer la connexion en une seule opération
            // saveConfig avec $activate=true va :
            // 1. Mettre connection_active=true dans le JSON
            // 2. Activer la connexion Laravel immédiatement
            \Log::info('switchToOnline: Appel de saveConfig avec activate=true', ['config' => $mysqlConfig]);
            $this->configService->saveConfig($mysqlConfig, true);

            // Vérifier que le flag a bien été sauvegardé
            $verifyConfig = $this->configService->getConfig();
            \Log::info('switchToOnline: Vérification après saveConfig', [
                'connection_active' => $verifyConfig['connection_active'] ?? 'NON DÉFINI',
                'type' => $verifyConfig['type'] ?? 'NON DÉFINI',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Passage en mode MySQL (En ligne) réussi',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du passage en ligne: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Migrer les données de SQLite vers MySQL
     */
    public function migrate(Request $request): JsonResponse
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        $validator = Validator::make($request->all(), [
            'confirm' => 'required',
            'agence_id' => 'nullable|integer',
            'agence_identifiant' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous devez confirmer la migration',
            ], 422);
        }

        try {
            $agenceId = $request->input('agence_id');
            $agenceIdentifiant = $request->input('agence_identifiant');

            $result = $this->migrationService->migrateSqliteToMysql($agenceId, $agenceIdentifiant);

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'details' => $result['details'] ?? [],
            ], $result['success'] ? 200 : 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la migration: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir l'historique des migrations
     */
    public function getMigrationHistory(Request $request): JsonResponse
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            // Récupérer la configuration (peut être en mode SQLite, mais contient les paramètres MySQL)
            $config = $this->configService->getConfig();

            // Vérifier que les paramètres MySQL sont présents
            if (empty($config['host']) || empty($config['database']) || empty($config['username'])) {
                return response()->json([
                    'success' => true,
                    'history' => [],
                ]);
            }

            // Créer une connexion MySQL temporaire pour accéder à l'historique
            $mysqlConfig = [
                'type' => 'mysql',
                'host' => $config['host'],
                'port' => $config['port'] ?? 3306,
                'database' => $config['database'],
                'username' => $config['username'],
                'password' => $config['password'] ?? '',
                'charset' => $config['charset'] ?? 'utf8mb4',
                'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci',
            ];

            // Configurer la connexion MySQL temporaire
            $connectionConfig = [
                'driver' => 'mysql',
                'host' => $mysqlConfig['host'],
                'port' => $mysqlConfig['port'],
                'database' => $mysqlConfig['database'],
                'username' => $mysqlConfig['username'],
                'password' => $mysqlConfig['password'],
                'charset' => $mysqlConfig['charset'],
                'collation' => $mysqlConfig['collation'],
                'prefix' => '',
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => null,
            ];
            config(['database.connections.mysql_migration' => $connectionConfig]);

            // Purger la connexion pour forcer la reconnexion avec la nouvelle config
            DB::purge('mysql_migration');

            // Vérifier si la table existe dans MySQL
            try {
                // Tester la connexion
                DB::connection('mysql_migration')->getPdo();

                // Vérifier si la table existe
                if (! DB::connection('mysql_migration')->getSchemaBuilder()->hasTable('database_migrations_history')) {
                    return response()->json([
                        'success' => true,
                        'history' => [],
                    ]);
                }
            } catch (\Throwable $e) {
                // Si la connexion ou la table n'existe pas, retourner un tableau vide
                \Log::warning('Erreur lors de la vérification de la connexion MySQL: '.$e->getMessage());

                return response()->json([
                    'success' => true,
                    'history' => [],
                ]);
            }

            $agenceId = $request->input('agence_id');
            $agenceIdentifiant = $request->input('agence_identifiant');
            $limit = $request->input('limit', 50);

            try {
                $query = \App\Models\DatabaseMigrationHistory::on('mysql_migration')
                    ->orderBy('date_execution', 'desc')
                    ->orderBy('created_at', 'desc');

                if ($agenceId) {
                    $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
                } elseif ($agenceIdentifiant) {
                    $query->where('agence_identifiant', $agenceIdentifiant);
                }

                $history = $query->limit($limit)->get();
            } catch (\Exception $e) {
                // Si l'accès au modèle échoue, retourner un tableau vide
                return response()->json([
                    'success' => true,
                    'history' => [],
                ]);
            }

            return response()->json([
                'success' => true,
                'history' => $history,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération de l\'historique: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            // En cas d'erreur, retourner un tableau vide plutôt qu'une erreur 500
            return response()->json([
                'success' => true,
                'history' => [],
            ]);
        }
    }

    /**
     * Obtenir la dernière date de migration
     */
    public function getLastMigrationDate(Request $request): JsonResponse
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => \App\Services\UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        try {
            // Récupérer la configuration (peut être en mode SQLite, mais contient les paramètres MySQL)
            $config = $this->configService->getConfig();

            // Vérifier que les paramètres MySQL sont présents
            if (empty($config['host']) || empty($config['database']) || empty($config['username'])) {
                return response()->json([
                    'success' => true,
                    'last_migration_date' => null,
                    'has_migration_today' => false,
                ]);
            }

            // Créer une connexion MySQL temporaire pour accéder à l'historique
            $mysqlConfig = [
                'type' => 'mysql',
                'host' => $config['host'],
                'port' => $config['port'] ?? 3306,
                'database' => $config['database'],
                'username' => $config['username'],
                'password' => $config['password'] ?? '',
                'charset' => $config['charset'] ?? 'utf8mb4',
                'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci',
            ];

            // Configurer la connexion MySQL temporaire
            $connectionConfig = [
                'driver' => 'mysql',
                'host' => $mysqlConfig['host'],
                'port' => $mysqlConfig['port'],
                'database' => $mysqlConfig['database'],
                'username' => $mysqlConfig['username'],
                'password' => $mysqlConfig['password'],
                'charset' => $mysqlConfig['charset'],
                'collation' => $mysqlConfig['collation'],
                'prefix' => '',
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => null,
            ];
            config(['database.connections.mysql_migration' => $connectionConfig]);

            // Purger la connexion pour forcer la reconnexion avec la nouvelle config
            DB::purge('mysql_migration');

            // Vérifier si la table existe dans MySQL
            try {
                // Tester la connexion
                DB::connection('mysql_migration')->getPdo();

                // Vérifier si la table existe
                if (! DB::connection('mysql_migration')->getSchemaBuilder()->hasTable('database_migrations_history')) {
                    return response()->json([
                        'success' => true,
                        'last_migration_date' => null,
                        'has_migration_today' => false,
                    ]);
                }
            } catch (\Throwable $e) {
                // Si la connexion ou la table n'existe pas, retourner des valeurs par défaut
                \Log::warning('Erreur lors de la vérification de la connexion MySQL: '.$e->getMessage());

                return response()->json([
                    'success' => true,
                    'last_migration_date' => null,
                    'has_migration_today' => false,
                ]);
            }

            $agenceId = $request->input('agence_id');
            $agenceIdentifiant = $request->input('agence_identifiant');

            try {
                $lastDate = \App\Models\DatabaseMigrationHistory::getLastMigrationDate($agenceId, $agenceIdentifiant, 'mysql_migration');
                $hasToday = \App\Models\DatabaseMigrationHistory::hasMigrationToday($agenceId, $agenceIdentifiant, 'mysql_migration');
            } catch (\Throwable $e) {
                // Si l'accès au modèle échoue, retourner des valeurs par défaut
                \Log::warning('Erreur lors de l\'accès au modèle de migration: '.$e->getMessage());

                return response()->json([
                    'success' => true,
                    'last_migration_date' => null,
                    'has_migration_today' => false,
                ]);
            }

            return response()->json([
                'success' => true,
                'last_migration_date' => $lastDate?->toDateString(),
                'has_migration_today' => $hasToday,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Erreur lors de la récupération de la date: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            // En cas d'erreur, retourner des valeurs par défaut plutôt qu'une erreur 500
            return response()->json([
                'success' => true,
                'last_migration_date' => null,
                'has_migration_today' => false,
            ]);
        }
    }

    /**
     * Obtenir l'état de la synchronisation des données
     */
    public function getSyncStatus(): JsonResponse
    {
        $config = $this->configService->getConfig();
        $scope = $this->resolveSyncScope($config);
        $pending = DB::table('sync_outbox')->whereNull('synced_at')->count();
        $lastPush = DB::table('sync_logs')->where('direction', 'push')->orderByDesc('id')->first();
        $lastPull = DB::table('sync_logs')->where('direction', 'pull')->orderByDesc('id')->first();
        $remoteUrl = trim((string) ($config['sync_remote_url'] ?? ''));
        if ($remoteUrl === '') {
            $remoteUrl = trim((string) config('sync.remote_url', ''));
        }
        $remoteToken = (string) ($config['sync_remote_token'] ?? '');
        if ($remoteToken === '') {
            $remoteToken = (string) config('sync.remote_token', '');
        }
        $remoteConfigured = $remoteUrl !== '' && $remoteToken !== '';
        $agences = \App\Models\Agence::query()
            ->select(['uuid', 'identifiant', 'libelle', 'type_agence', 'statut'])
            ->orderBy('libelle')
            ->get()
            ->map(fn ($a) => [
                'uuid' => (string) $a->uuid,
                'identifiant' => $a->identifiant,
                'libelle' => $a->libelle,
                'type_agence' => $a->type_agence,
                'statut' => $a->statut,
            ])->values();

        return response()->json([
            'success' => true,
            'sync' => [
                'mode' => $config['sync_mode'] ?? 'manual',
                'interval_minutes' => (int) ($config['sync_interval_minutes'] ?? 30),
                'remote_configured' => $remoteConfigured,
                'remote_url' => $remoteUrl,
                'remote_app_id' => (string) ($config['sync_remote_app_id'] ?? ''),
                'has_remote_token' => $remoteToken !== '',
                'can_run' => $remoteConfigured && $this->configService->getActualConnectionType() === 'sqlite',
                'pending_changes' => $pending,
                'scope_mode' => $scope['mode'],
                'scope_agence_uuids' => $scope['agence_uuids'],
                'scope_agences' => $agences->whereIn('uuid', $scope['agence_uuids'])->values(),
                'available_agences' => $agences,
                'last_push' => $lastPush ? [
                    'status' => $lastPush->status,
                    'finished_at' => $lastPush->finished_at,
                    'pushed_count' => $lastPush->pushed_count,
                    'error' => $lastPush->error,
                ] : null,
                'last_pull' => $lastPull ? [
                    'status' => $lastPull->status,
                    'finished_at' => $lastPull->finished_at,
                    'pulled_count' => $lastPull->pulled_count,
                    'conflict_count' => $lastPull->conflict_count,
                    'error' => $lastPull->error,
                ] : null,
            ],
        ]);
    }

    /**
     * Rapport détaillé des dernières synchronisations (par table et historique).
     */
    public function getSyncReport(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->integer('limit', 20), 1), 50);

        $runs = SyncLog::query()
            ->orderByDesc('id')
            ->limit($limit * 5)
            ->get()
            ->reject(function (SyncLog $log): bool {
                return is_array($log->meta) && ($log->meta['parent_id'] ?? null) !== null;
            })
            ->take($limit)
            ->map(function (SyncLog $log): array {
                $meta = is_array($log->meta) ? $log->meta : [];
                $isComplete = ($meta['mode'] ?? null) === 'reconcile';
                $durationMs = $log->started_at && $log->finished_at
                    ? (int) $log->started_at->diffInMilliseconds($log->finished_at)
                    : null;

                return [
                    'id' => $log->id,
                    'type' => $isComplete ? 'complete' : 'partial',
                    'direction' => $log->direction,
                    'status' => $log->status,
                    'started_at' => $log->started_at?->toIso8601String(),
                    'finished_at' => $log->finished_at?->toIso8601String(),
                    'duration_ms' => $durationMs,
                    'pushed_count' => (int) $log->pushed_count,
                    'pulled_count' => (int) $log->pulled_count,
                    'conflict_count' => (int) $log->conflict_count,
                    'pending_count' => (int) ($meta['pending'] ?? 0),
                    'tables' => is_array($meta['tables'] ?? null) ? $meta['tables'] : [],
                    'details' => is_array($meta['details'] ?? null) ? $meta['details'] : [],
                    'error' => $log->error,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'report' => [
                'runs' => $runs,
            ],
        ]);
    }

    /**
     * Lancer une synchronisation manuelle (push/pull)
     */
    public function runSync(Request $request): JsonResponse
    {
        @set_time_limit(120);
        $validator = Validator::make($request->all(), [
            'direction' => 'nullable|in:both,push,pull',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Paramètres invalides',
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($this->configService->getActualConnectionType() !== 'sqlite') {
            return response()->json([
                'success' => false,
                'message' => 'La synchronisation automatique/manuelle est disponible en mode local. Passez en mode local pour synchroniser avec l\'espace en ligne.',
            ], 422);
        }

        $syncConfig = $this->getSyncStatus()->getData(true)['sync'] ?? [];
        if (! ($syncConfig['remote_configured'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Le serveur de synchronisation n’est pas configuré. Renseignez l’adresse du serveur et la clé d’authentification.',
            ], 422);
        }

        $direction = $request->input('direction', 'both');
        $result = ['push' => null, 'pull' => null];
        $scope = $this->resolveSyncScope();

        try {
            if (in_array($direction, ['both', 'push'], true)) {
                $result['push'] = $this->syncService->push(null, $scope);
            }
            if (in_array($direction, ['both', 'pull'], true)) {
                $result['pull'] = $this->syncService->pull(null, $scope);
            }

            return response()->json([
                'success' => true,
                'message' => 'Synchronisation terminée avec succès.',
                'result' => $result,
                'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Erreur synchronisation manuelle: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la synchronisation: '.$e->getMessage(),
                'result' => $result,
                'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
            ], 500);
        }
    }

    /**
     * Tester la connexion au serveur distant de synchronisation (sans synchroniser les données).
     */
    public function testSyncConnection(): JsonResponse
    {
        $result = $this->syncService->testRemoteConnection();

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'test' => $result,
            'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
        ], $result['success'] ? 200 : 422);
    }

    public function saveSyncConfig(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sync_remote_url' => ['nullable', 'string', 'max:500'],
            'sync_remote_app_id' => ['nullable', 'string', 'max:255'],
            'sync_remote_token' => ['nullable', 'string', 'max:1000'],
            'sync_scope_mode' => ['nullable', 'in:all,selected'],
            'sync_agence_uuids' => ['nullable', 'array'],
            'sync_agence_uuids.*' => ['string'],
        ]);

        $config = $this->configService->getConfig();
        if ($request->has('sync_remote_url')) {
            $config['sync_remote_url'] = trim((string) ($validated['sync_remote_url'] ?? ''));
        }
        if ($request->has('sync_remote_app_id')) {
            $config['sync_remote_app_id'] = trim((string) ($validated['sync_remote_app_id'] ?? ''));
        }
        if ($request->has('sync_remote_token')) {
            $config['sync_remote_token'] = $validated['sync_remote_token'] ?? '';
        }
        if ($request->has('sync_scope_mode')) {
            $config['sync_scope_mode'] = $validated['sync_scope_mode'] ?? 'all';
        }
        if ($request->has('sync_agence_uuids')) {
            $config['sync_agence_uuids'] = $validated['sync_agence_uuids'] ?? [];
        }

        $this->configService->saveConfig($config);

        return response()->json([
            'success' => true,
            'message' => 'Configuration de synchronisation enregistrée.',
            'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
        ]);
    }

    /**
     * Prépare une réconciliation complète: snapshot distant + mise en file complète.
     */
    public function prepareReconcileSync(Request $request): JsonResponse
    {
        @set_time_limit(120);

        if ($this->configService->getActualConnectionType() !== 'sqlite') {
            return response()->json([
                'success' => false,
                'message' => 'La réconciliation est disponible en mode local. Passez en mode local pour aligner les données avec l\'espace en ligne.',
            ], 422);
        }

        $syncConfig = $this->getSyncStatus()->getData(true)['sync'] ?? [];
        if (! ($syncConfig['remote_configured'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Le serveur de synchronisation n’est pas configuré. Renseignez l’adresse du serveur et la clé d’authentification.',
            ], 422);
        }

        try {
            $phase = (string) $request->input('phase', 'all');

            if ($phase === 'finish') {
                $scope = $this->resolveSyncScope();
                $stateKey = $this->syncService->scopedStateKey('last_full_reconcile_at', $scope);
                \App\Models\SyncState::query()->updateOrCreate(
                    ['key' => $stateKey],
                    ['value' => now()->toIso8601String()]
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Alignement complet marqué comme terminé.',
                    'result' => ['phase' => 'finish', 'done' => true],
                    'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
                ]);
            }

            $index = max(0, (int) $request->input('index', 0));
            $tables = $this->syncService->getTableOrder();
            $total = count($tables);
            $table = $tables[$index] ?? null;

            if ($phase === 'snapshot' || $phase === 'queue') {
                if ($table === null) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Préparation terminée.',
                        'result' => [
                            'phase' => $phase,
                            'done' => true,
                            'index' => $index,
                            'next_index' => $index,
                            'total' => $total,
                            'table' => null,
                            'pending' => DB::table('sync_outbox')->whereNull('synced_at')->count(),
                        ],
                        'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
                    ]);
                }

                $forceFull = $request->boolean('force_full');
                $since = null;
                $scope = $this->resolveSyncScope();
                if (in_array($phase, ['queue', 'snapshot'], true) && ! $forceFull) {
                    $stateKey = $this->syncService->scopedStateKey('last_full_reconcile_at', $scope);
                    $since = \App\Models\SyncState::query()->where('key', $stateKey)->value('value');
                    if (! $since && $this->syncService->isAllScope($scope)) {
                        $since = \App\Models\SyncState::query()->where('key', 'last_full_reconcile_at')->value('value');
                    }
                    $since = is_string($since) && $since !== '' ? $since : null;
                }

                $scope = $this->resolveSyncScope();
                $result = $phase === 'snapshot'
                    ? $this->syncService->pullSnapshot([$table], $since, $scope)
                    : ['queued' => $this->syncService->queueFullPush([$table], $since, $forceFull, $scope)];

                $nextIndex = $index + 1;
                $done = $nextIndex >= $total;

                return response()->json([
                    'success' => true,
                    'message' => $phase === 'snapshot' ? 'Snapshot distant en cours...' : 'Préparation des données locales...',
                    'result' => array_merge($result, [
                        'phase' => $phase,
                        'done' => $done,
                        'index' => $index,
                        'next_index' => $nextIndex,
                        'total' => $total,
                        'table' => $table,
                        'pending' => DB::table('sync_outbox')->whereNull('synced_at')->count(),
                        'differential' => $phase === 'queue' ? (! $forceFull && $since !== null) : null,
                        'since' => $since,
                    ]),
                    'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
                ]);
            }

            $scope = $this->resolveSyncScope();
            $snapshot = $this->syncService->pullSnapshot(null, null, $scope);
            $queued = $this->syncService->queueFullPush(null, null, false, $scope);
            $pending = DB::table('sync_outbox')->whereNull('synced_at')->count();

            return response()->json([
                'success' => true,
                'message' => 'Préparation terminée. Envoi des données en cours...',
                'result' => [
                    'phase' => $phase,
                    'snapshot' => $snapshot,
                    'queued' => $queued,
                    'pending' => $pending,
                    'done' => true,
                ],
                'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Erreur préparation réconciliation sync: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => $this->syncService->friendlyRemoteExceptionMessage($e),
                'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
            ], 500);
        }
    }

    /**
     * Réconciliation bidirectionnelle complète: snapshot distant + push complet local + résolutions FK.
     */
    public function reconcileSync(): JsonResponse
    {
        if ($this->configService->getActualConnectionType() !== 'sqlite') {
            return response()->json([
                'success' => false,
                'message' => 'La réconciliation est disponible en mode local. Passez en mode local pour aligner les données avec l\'espace en ligne.',
            ], 422);
        }

        $syncConfig = $this->getSyncStatus()->getData(true)['sync'] ?? [];
        if (! ($syncConfig['remote_configured'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Le serveur de synchronisation n’est pas configuré. Renseignez l’adresse du serveur et la clé d’authentification.',
            ], 422);
        }

        try {
            $scope = $this->resolveSyncScope();
            $result = $this->syncService->reconcile(3, $scope);

            return response()->json([
                'success' => true,
                'message' => 'Réconciliation bidirectionnelle terminée.',
                'result' => $result,
                'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Erreur réconciliation sync: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la réconciliation: '.$e->getMessage(),
                'sync' => $this->getSyncStatus()->getData(true)['sync'] ?? null,
            ], 500);
        }
    }

    /**
     * @return array{mode:string,agence_uuids:array<int,string>}
     */
    private function resolveSyncScope(?array $config = null): array
    {
        $config = $config ?? $this->configService->getConfig();
        $mode = in_array(($config['sync_scope_mode'] ?? 'all'), ['all', 'selected'], true)
            ? (string) $config['sync_scope_mode']
            : 'all';
        $uuids = is_array($config['sync_agence_uuids'] ?? null) ? $config['sync_agence_uuids'] : [];
        $uuids = array_values(array_unique(array_filter(array_map(function ($v) {
            if (! is_string($v)) {
                return null;
            }
            $v = strtolower(trim($v));

            return preg_match('/^[0-9a-f-]{36}$/', $v) ? $v : null;
        }, $uuids))));

        if ($mode !== 'selected' || $uuids === []) {
            return ['mode' => 'all', 'agence_uuids' => []];
        }

        if (Schema::hasTable('agences') && Schema::hasColumn('agences', 'uuid')) {
            $existing = DB::table('agences')->whereIn('uuid', $uuids)->pluck('uuid')->map(fn ($v) => strtolower((string) $v))->all();
            $uuids = array_values(array_intersect($uuids, $existing));
        }

        if ($uuids === []) {
            return ['mode' => 'all', 'agence_uuids' => []];
        }

        return ['mode' => 'selected', 'agence_uuids' => $uuids];
    }
}
