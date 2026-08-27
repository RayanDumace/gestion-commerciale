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
            if (isset($config['password']) && !empty($config['password'])) {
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
                'message' => 'Erreur lors de la récupération de la configuration: ' . $e->getMessage(),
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
                'message' => 'Données invalides: ' . $validator->errors()->first(),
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

            return response()->json([
                'success' => true,
                'message' => 'Configuration sauvegardée avec succès',
                'config' => $savedConfig,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la sauvegarde: ' . $e->getMessage(),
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
                'has_password' => !empty($password),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du mot de passe: ' . $e->getMessage(),
            ], 500);
        }
    }
}

