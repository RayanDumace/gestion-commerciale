<?php

namespace App\Http\Controllers;

use App\Services\DatabaseConfigService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicDatabaseConfigController extends Controller
{
    public function __construct(
        private DatabaseConfigService $configService
    ) {
        // Pas de middleware auth - route publique
    }

    /**
     * Obtenir la configuration actuelle (publique)
     */
    public function show(): JsonResponse
    {
        try {
            $config = $this->configService->getConfig();

            // Masquer le mot de passe
            if (isset($config['password']) && ! empty($config['password'])) {
                $config['password'] = str_repeat('•', 8);
                $config['has_password'] = true;
            } else {
                $config['password'] = '';
                $config['has_password'] = false;
            }

            return response()->json([
                'success' => true,
                'config' => $config,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération de la configuration: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tester la connexion à la base de données (publique)
     */
    public function testConnection(Request $request): JsonResponse
    {
        $data = $request->all();

        // Nettoyer les valeurs null pour MySQL
        if ($data['type'] === 'mysql') {
            if (empty($data['host'])) {
                $data['host'] = '127.0.0.1';
            }
            if (empty($data['port']) || $data['port'] === null) {
                $data['port'] = 3306;
            }
        }

        $validator = Validator::make($data, [
            'type' => 'required|in:sqlite,mysql',
            'host' => 'required_if:type,mysql|nullable|string|max:255',
            'port' => 'required_if:type,mysql|nullable|integer|min:1|max:65535',
            'database' => 'required_if:type,mysql|nullable|string|max:255',
            'username' => 'required_if:type,mysql|nullable|string|max:255',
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
     * Sauvegarder la configuration (publique - avec limitation de sécurité)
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
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $data = $request->all();
            $activate = $request->boolean('activate') && ($data['type'] ?? null) === 'mysql';

            // Vérifier la connexion avant d'activer réellement le mode en ligne
            if ($activate) {
                $testResult = $this->configService->testConnection($data, true);

                if (! $testResult['success']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Impossible de passer en ligne. '.$testResult['message'],
                    ], 400);
                }
            }

            // Sauvegarder la configuration
            // Le test de connexion est fait côté frontend avant d'appeler cette méthode
            $this->configService->saveConfig($data, $activate);

            if (($data['type'] ?? 'sqlite') !== 'mysql') {
                $this->ensureLocalSqliteReady();
            }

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

            return response()->json([
                'success' => true,
                'message' => 'Configuration sauvegardée avec succès',
                'config' => $savedConfig,
            ]);
        } catch (\Exception $e) {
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

    /**
     * Passer en mode en ligne en réutilisant les paramètres enregistrés
     */
    public function switchToOnline(): JsonResponse
    {
        try {
            $config = $this->configService->getConfig();
            $config['type'] = 'mysql';

            $isConfigured = ! empty($config['host']) && ! empty($config['database']) && ! empty($config['username']);

            if (! $isConfigured) {
                return response()->json([
                    'success' => false,
                    'code' => 'no_online_config',
                    'message' => 'Aucune instance en ligne configurée.',
                ], 422);
            }

            $testResult = $this->configService->testConnection($config, true);

            if (! $testResult['success']) {
                return response()->json([
                    'success' => false,
                    'code' => 'connection_failed',
                    'message' => 'Impossible de passer en ligne. '.$testResult['message'],
                ], 400);
            }

            // Sauvegarder en conservant les paramètres et activer la connexion
            $this->configService->saveConfig($config, true);

            return response()->json([
                'success' => true,
                'message' => 'Mode en ligne activé avec succès',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du passage en ligne: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Passer en mode local en conservant les paramètres en ligne enregistrés
     */
    public function switchToOffline(): JsonResponse
    {
        try {
            $config = $this->configService->getConfig();
            $config['type'] = 'sqlite';

            $this->configService->saveConfig($config, false);
            $this->ensureLocalSqliteReady();

            return response()->json([
                'success' => true,
                'message' => 'Mode local activé avec succès',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du passage hors ligne: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Initialise la base SQLite locale si elle n'a pas encore de schéma.
     */
    private function ensureLocalSqliteReady(): void
    {
        $sqlitePath = $this->configService->resolveSqlitePath();

        if (! file_exists($sqlitePath)) {
            @touch($sqlitePath);
        }

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite' => [
            'driver' => 'sqlite',
            'database' => $sqlitePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        \Illuminate\Support\Facades\DB::purge('sqlite');

        if (! \Illuminate\Support\Facades\Schema::connection('sqlite')->hasTable('users')) {
            \Illuminate\Support\Facades\Artisan::call('migrate', [
                '--database' => 'sqlite',
                '--force' => true,
            ]);

            try {
                \Illuminate\Support\Facades\Artisan::call('db:seed', [
                    '--database' => 'sqlite',
                    '--force' => true,
                ]);
            } catch (\Throwable $seedException) {
                \Log::warning('Seed automatique SQLite impossible: '.$seedException->getMessage());
            }
        }
    }
}
