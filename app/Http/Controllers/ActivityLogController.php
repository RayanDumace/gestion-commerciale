<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    /**
     * Récupérer tous les logs d'activité avec filtres
     */
    public function index(Request $request): JsonResponse
    {
        if ($request->filled('user_uuid') && ! $request->filled('user_id')) {
            $request->merge(['user_id' => \App\Services\UuidForeignKeyResolver::value($request, 'user', 'users')]);
        }
        $query = ActivityLog::query()
            ->with('user')
            ->orderBy('performed_at', 'desc')
            ->orderBy('id', 'desc');

        // Filtres
        if ($request->filled('user_id')) {
            ActivityLog::applyUserFilter($query, $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('resource')) {
            $query->where('resource', $request->resource);
        }

        if ($request->filled('model_type')) {
            $query->where('model_type', $request->model_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('performed_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('performed_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('resource', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) $request->get('per_page', 10);
        $perPage = max(1, min($perPage, 100));

        $logs = $query->paginate($perPage)->through(function ($log) {
            $presentation = $this->presentLog($log);

            return [
                'id' => $log->id,
                'code' => $log->code, // ✨ Code unique ajouté
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'action' => $presentation['action'],
                'action_label' => $presentation['action_label'],
                'resource' => $presentation['resource'],
                'resource_label' => $presentation['resource_label'],
                'model_type' => $log->model_type,
                'model_uuid' => $log->model_uuid,
                'description' => $presentation['description'],
                'formatted_description' => $presentation['description'],
                'entity_identifier' => $this->getEntityIdentifier($log),
                'properties' => $log->properties,
                'formatted_properties' => $log->formatted_properties,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'route' => $log->route,
                'method' => $log->method,
                'performed_at' => $log->performed_at,
                'performed_at_human' => $log->performed_at->diffForHumans(),
                'performed_at_formatted' => $log->performed_at->format('d/m/Y H:i:s'),
            ];
        });

        $filters = \Illuminate\Support\Facades\Cache::remember(
            'activity_logs.filters',
            now()->addMinutes(10),
            fn (): array => [
                'available_actions' => $this->getAvailableActions(),
                'available_resources' => $this->getAvailableResources(),
                'available_users' => $this->getAvailableUsers(),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $logs,
            'filters' => $filters,
        ]);
    }

    /**
     * Récupérer les statistiques des logs d'activité
     */
    public function statistics(Request $request): JsonResponse
    {
        $dateFrom = $request->get('date_from', now()->subDays(30));
        $dateTo = $request->get('date_to', now());

        $userColumn = ActivityLog::userFilterColumn();

        $stats = [
            'total_logs' => ActivityLog::whereBetween('performed_at', [$dateFrom, $dateTo])->count(),
            'logs_by_action' => ActivityLog::whereBetween('performed_at', [$dateFrom, $dateTo])
                ->select('action', DB::raw('count(*) as count'))
                ->groupBy('action')
                ->orderBy('count', 'desc')
                ->get(),
            'logs_by_resource' => ActivityLog::whereBetween('performed_at', [$dateFrom, $dateTo])
                ->select('resource', DB::raw('count(*) as count'))
                ->groupBy('resource')
                ->orderBy('count', 'desc')
                ->get(),
            'logs_by_user' => ActivityLog::with('user')
                ->whereBetween('performed_at', [$dateFrom, $dateTo])
                ->select($userColumn, DB::raw('count(*) as count'))
                ->groupBy($userColumn)
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($log) use ($userColumn) {
                    $identifier = $log->{$userColumn};

                    return [
                        'user_id' => $userColumn === 'user_id' ? $identifier : \App\Services\UuidForeignKeyResolver::idForUuid('users', $identifier),
                        'user_uuid' => $userColumn === 'user_uuid' ? $identifier : \App\Services\UuidForeignKeyResolver::uuidForId('users', $identifier),
                        'user_name' => $log->user ? $log->user->name : 'Utilisateur supprimé',
                        'count' => $log->count,
                    ];
                }),
            'daily_activity' => ActivityLog::whereBetween('performed_at', [$dateFrom, $dateTo])
                ->select(DB::raw('DATE(performed_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
            'hourly_activity' => ActivityLog::whereBetween('performed_at', [$dateFrom, $dateTo])
                ->select(DB::raw($this->hourExpression().' as hour'), DB::raw('count(*) as count'))
                ->groupBy('hour')
                ->orderBy('hour')
                ->get(),
        ];

        return response()->json([
            'success' => true,
            'statistics' => $stats,
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
        ]);
    }

    /**
     * Obtenir une expression SQL portable pour extraire l'heure d'une date.
     */
    private function hourExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%H', performed_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(HOUR FROM performed_at)',
            default => 'HOUR(performed_at)',
        };
    }

    /**
     * Récupérer les logs récents pour le dashboard
     */
    public function recent(Request $request): JsonResponse
    {
        $limit = $request->get('limit', 10);

        $logs = ActivityLog::with(['user'])
            ->orderBy('performed_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'user' => $log->user ? [
                        'id' => $log->user->id,
                        'name' => $log->user->name,
                    ] : null,
                    'action' => $log->action,
                    'action_label' => $this->getActionLabel($log->action),
                    'resource' => $log->resource,
                    'resource_label' => $this->getResourceLabel($log->resource),
                    'description' => $log->description,
                    'performed_at' => $log->performed_at,
                    'performed_at_human' => $log->performed_at->diffForHumans(),
                ];
            });

        return response()->json([
            'success' => true,
            'logs' => $logs,
        ]);
    }

    /**
     * Récupérer les logs pour un utilisateur spécifique
     */
    public function userLogs(Request $request, $userId)
    {
        $query = ActivityLog::with(['model'])
            ->orderBy('performed_at', 'desc');

        ActivityLog::applyUserFilter($query, $userId);

        // Filtres
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('resource')) {
            $query->where('resource', $request->resource);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('performed_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('performed_at', '<=', $request->date_to);
        }

        $perPage = $request->get('per_page', 25);
        $logs = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $logs,
        ]);
    }

    /**
     * Récupérer les logs pour une ressource spécifique
     */
    public function resourceLogs(Request $request, $modelType, $modelId)
    {
        $query = ActivityLog::with(['user']);
        ActivityLog::applyModelFilter($query, $modelType, $modelId);

        $logs = $query->orderBy('performed_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'logs' => $logs,
        ]);
    }

    /**
     * Exporter les logs d'activité
     */
    public function export(Request $request)
    {
        if ($request->filled('user_uuid') && ! $request->filled('user_id')) {
            $request->merge(['user_id' => \App\Services\UuidForeignKeyResolver::value($request, 'user', 'users')]);
        }
        $format = $request->query('format', 'pdf');
        $query = ActivityLog::with(['user']);

        // Appliquer les mêmes filtres que dans index()
        if ($request->filled('user_id')) {
            ActivityLog::applyUserFilter($query, $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('resource')) {
            $query->where('resource', $request->resource);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('performed_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('performed_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('performed_at', 'desc')->get();
        $filtres = $request->only(['user_id', 'action', 'resource', 'date_from', 'date_to']);

        // Export CSV/TXT
        if (in_array($format, ['csv', 'txt'])) {
            $delimiter = ';';
            $mime = $format === 'csv' ? 'text/csv' : 'text/plain';

            $headers = [
                'Content-Type' => $mime,
                'Content-Disposition' => 'attachment; filename="logs_activite_'.now()->format('Y-m-d_His').'.'.$format.'"',
                'Cache-Control' => 'no-store, no-cache',
                'Pragma' => 'no-cache',
            ];

            $callback = function () use ($logs, $delimiter) {
                $output = fopen('php://output', 'w');

                // Mentions légales
                $mentionsLegales = [
                    '=== EXCELTAX SAFE X I ===',
                    "Système de Gestion d'Entreprise Intégré",
                    'Version 1.0 - © '.date('Y').' ',
                    'Ce document est généré automatiquement par le logiciel Exceltax Safe X I',
                    'Toute reproduction ou modification non autorisée est interdite',
                    '================================',
                    '',
                ];

                foreach ($mentionsLegales as $ligne) {
                    fputcsv($output, [$ligne], $delimiter);
                }

                // En-têtes
                $headers = [
                    'Code',
                    'ID',
                    'Utilisateur',
                    'Email',
                    'Action',
                    'Ressource',
                    'Description',
                    'IP',
                    'Date/Heure',
                ];
                fputcsv($output, $headers, $delimiter);

                // Données
                foreach ($logs as $log) {
                    $data = [
                        $log->code ?? '',
                        $log->id,
                        $log->user ? $log->user->name : 'Système',
                        $log->user ? $log->user->email : '',
                        $log->action,
                        $log->resource ?? '',
                        $log->description ?? '',
                        $log->ip_address ?? '',
                        $log->performed_at->format('d/m/Y H:i:s'),
                    ];
                    fputcsv($output, $data, $delimiter);
                }
                fclose($output);
            };

            // Log de l'exportation
            ActivityLog::log(
                action: 'exported',
                user: auth()->user(),
                description: "Export des logs d'activité ($format)",
                properties: [
                    'format' => $format,
                    'filters' => $filtres,
                    'total_logs' => $logs->count(),
                    'exported_at' => now()->toISOString(),
                ]
            );

            return response()->stream($callback, 200, $headers);
        }

        // Export PDF
        $entreprise = \App\Models\ParametreSociete::first();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.activity_logs', [
            'logs' => $logs,
            'date_export' => now()->format('d/m/Y H:i'),
            'filtres' => $filtres,
            'entreprise' => $entreprise,
            'code_document' => 'LOG-'.now()->format('YmdHis'),
        ]);

        // Log de l'exportation
        ActivityLog::log(
            action: 'exported',
            user: auth()->user(),
            description: 'Export des logs d\'activité (PDF)',
            properties: [
                'format' => 'pdf',
                'filters' => $filtres,
                'total_logs' => $logs->count(),
                'exported_at' => now()->toISOString(),
            ]
        );

        return $pdf->download('logs_activite_'.now()->format('Y-m-d_His').'.pdf');
    }

    /**
     * Nettoyer les anciens logs
     */
    public function cleanup(Request $request)
    {
        $days = $request->get('days', 90); // Par défaut, garder 90 jours

        $deletedCount = ActivityLog::where('performed_at', '<', now()->subDays($days))->delete();

        // Log du nettoyage
        ActivityLog::log(
            action: 'deleted',
            user: auth()->user(),
            description: "Nettoyage des logs d'activité",
            properties: [
                'days_kept' => $days,
                'deleted_count' => $deletedCount,
                'cleaned_at' => now()->toISOString(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "{$deletedCount} logs supprimés (conservation de {$days} jours)",
            'deleted_count' => $deletedCount,
        ]);
    }

    /**
     * Obtenir le label d'une action
     */
    private function getActionLabel(string $action): string
    {
        $labels = [
            'created' => '🆕 Créé',
            'updated' => '✏️ Modifié',
            'deleted' => '🗑️ Supprimé',
            'viewed' => '👁️ Consulté',
            'exported' => '📤 Exporté',
            'imported' => '📥 Importé',
            'restored' => '🔄 Restauré',
            'accessed' => '🔍 Accédé',
            'validated' => '✅ Validé',
            'approved' => '👍 Approuvé',
            'rejected' => '👎 Rejeté',
            'archived' => '📦 Archivé',
            'logged_in' => '🔐 Connexion',
            'logged_out' => '🚪 Déconnexion',
            'password_changed' => '🔑 Mot de passe modifié',
            'role_assigned' => '👤 Rôle attribué',
            'permission_granted' => '🔓 Permission accordée',
            'data_backup' => '💾 Sauvegarde',
            'system_maintenance' => '🔧 Maintenance',
            'synced' => '🔄 Synchronisation',
        ];

        return $labels[$action] ?? '📋 '.ucfirst($action);
    }

    /**
     * Obtenir le label d'une ressource
     */
    private function getResourceLabel(?string $resource): string
    {
        if (empty($resource)) {
            return 'Ressource inconnue';
        }

        $labels = [
            'user' => '👤 Utilisateur',
            'commercial' => '👨‍💼 Commercial',
            'agence' => '🏢 Agence',
            'article' => '📦 Article',
            'client' => '👥 Client',
            'facture' => '🧾 Facture',
            'proforma' => '📄 Proforma',
            'creance' => '📋 Créance',
            'bon_commande' => '📋 Bon de commande',
            'boncommande' => '📋 Bon de commande',
            'stock' => '📊 Stock',
            'caisse' => '💰 Caisse',
            'banque' => '🏦 Banque',
            'role' => '👤 Rôle',
            'permission' => '🔑 Permission',
            'commande' => '📋 Commande',
            'livraison' => '🚚 Livraison',
            'paiement' => '💳 Paiement',
            'rapport' => '📈 Rapport',
            'configuration' => '⚙️ Configuration',
            'database_settings' => '⚙️ Paramètres base de données',
            'database-settings' => '⚙️ Paramètres base de données',
            'synchronisation' => '🔄 Synchronisation',
            'sync' => '🔄 Synchronisation',
        ];

        return $labels[$resource] ?? ucfirst(str_replace(['-', '_'], ' ', $resource));
    }

    /**
     * Construire une présentation lisible du log, en corrigeant les anciens logs techniques ambigus.
     *
     * @return array{action:string,action_label:string,resource:?string,resource_label:string,description:?string}
     */
    private function presentLog(ActivityLog $log): array
    {
        $resource = $log->resource;
        $action = $log->action;
        $description = $log->description;
        $properties = is_array($log->properties) ? $log->properties : [];
        $url = is_string($properties['url'] ?? null) ? $properties['url'] : '';
        $route = is_string($log->route) ? $log->route : '';
        $data = is_array($properties['data'] ?? null) ? $properties['data'] : [];
        $userName = $log->user?->name ?? 'Utilisateur anonyme';

        if (empty($resource) && $url !== '') {
            $resource = $this->inferResourceFromUrl($url);
        }

        $resourceLabel = $this->getResourceLabel($resource);
        $actionLabel = $this->getActionLabel($action);

        $path = $url !== '' ? (parse_url($url, PHP_URL_PATH) ?: $url) : '';

        if ($path !== '' && str_contains($path, '/database-settings/sync-run')) {
            $direction = is_string($data['direction'] ?? null) ? $data['direction'] : null;
            $directionLabel = match ($direction) {
                'push' => ' (envoi vers le serveur)',
                'pull' => ' (récupération depuis le serveur)',
                'both' => ' (envoi et récupération)',
                default => '',
            };
            $action = 'synced';
            $actionLabel = $this->getActionLabel($action);
            $resource = 'synchronisation';
            $resourceLabel = $this->getResourceLabel($resource);
            $description = "{$userName} a lancé une synchronisation{$directionLabel}";
        } elseif ($path !== '' && str_contains($path, '/database-settings/sync-reconcile')) {
            $action = 'synced';
            $actionLabel = $this->getActionLabel($action);
            $resource = 'synchronisation';
            $resourceLabel = $this->getResourceLabel($resource);
            $description = "{$userName} a lancé un alignement complet de synchronisation";
        } elseif ($path !== '' && str_contains($path, '/database-settings/sync-test')) {
            $action = 'accessed';
            $actionLabel = $this->getActionLabel($action);
            $resource = 'database_settings';
            $resourceLabel = $this->getResourceLabel($resource);
            $description = "{$userName} a testé la connexion de synchronisation";
        } elseif ($path !== '' && str_contains($path, '/database-settings/test')) {
            $action = 'accessed';
            $actionLabel = $this->getActionLabel($action);
            $resource = 'database_settings';
            $resourceLabel = $this->getResourceLabel($resource);
            $description = "{$userName} a testé la connexion à la base de données";
        } elseif ($path !== '' && str_contains($path, '/database-settings/switch-to-online')) {
            $action = 'updated';
            $actionLabel = $this->getActionLabel($action);
            $resource = 'database_settings';
            $resourceLabel = $this->getResourceLabel($resource);
            $description = "{$userName} a basculé la base de données en mode en ligne";
        } elseif ($path !== '' && preg_match('#/database-settings(?:$|/)#', $path) === 1) {
            $resource = 'database_settings';
            $resourceLabel = $this->getResourceLabel($resource);
            if ($action === 'created') {
                $description = "{$userName} a enregistré les paramètres de base de données";
            } elseif ($action === 'updated') {
                $description = "{$userName} a modifié les paramètres de base de données";
            }
        } elseif ($route === 'login' || $action === 'logged_in') {
            $resource = 'user';
            $resourceLabel = $this->getResourceLabel($resource);
            $action = 'logged_in';
            $actionLabel = $this->getActionLabel($action);
            $description = "{$userName} s'est connecté au système";
        } elseif ($route === 'logout' || $action === 'logged_out') {
            $resource = 'user';
            $resourceLabel = $this->getResourceLabel($resource);
            $action = 'logged_out';
            $actionLabel = $this->getActionLabel($action);
            $description = "{$userName} s'est déconnecté du système";
        }

        if ($resourceLabel === 'Ressource inconnue') {
            $resourceLabel = 'Système';
            if (empty($description)) {
                $description = $path !== ''
                    ? "{$userName} a effectué une action sur {$path}"
                    : "{$userName} a effectué une action système";
            }
        }

        return [
            'action' => $action,
            'action_label' => $actionLabel,
            'resource' => $resource,
            'resource_label' => $resourceLabel,
            'description' => $description,
        ];
    }

    /**
     * Obtenir l'identifiant affichable de l'entité concernée par le log (nom client, code facture, n° livraison, etc.)
     */
    private function getEntityIdentifier(ActivityLog $log): ?string
    {
        $props = $log->properties ?? [];
        $resource = $log->resource;

        // Quand le log vient du middleware, resource peut être null ; le déduire depuis l'URL si possible
        if (empty($resource) && ! empty($props['url'])) {
            $resource = $this->inferResourceFromUrl($props['url']);
        }

        // 1) Si on a model_type + model_uuid, tenter de charger le modèle et récupérer le libellé
        $modelColumns = ActivityLog::modelColumns();
        $modelIdentifier = $log->getAttribute($modelColumns['key']);

        if ($log->model_type && $modelIdentifier) {
            $label = $this->getIdentifierFromModel($log->model_type, $modelIdentifier);
            if ($label !== null) {
                return $label;
            }
            // Modèle supprimé ou introuvable : essayer properties.old ou properties.attributes
            $label = $this->getIdentifierFromProperties($resource, $props['old'] ?? $props['attributes'] ?? []);
            if ($label !== null) {
                return $label;
            }
        }

        // 2) Log sans modèle (ex. middleware) : extraire depuis properties.data (body de la requête)
        $data = $props['data'] ?? [];
        if (is_array($data)) {
            $label = $this->getIdentifierFromProperties($resource, $data);
            if ($label !== null) {
                return $label;
            }
        }

        // 3) Champs connus dans properties à la racine (export, etc.)
        $label = $this->getIdentifierFromProperties($resource, $props);

        return $label;
    }

    /**
     * Déduire le nom de ressource depuis l'URL (ex. /api/clients -> clients)
     */
    private function inferResourceFromUrl(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! $path) {
            return null;
        }
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== '' && ! in_array($s, ['api', 'admin'], true)));

        return $segments[0] ?? null;
    }

    /**
     * Récupérer le libellé depuis un modèle chargé (Client->nom, Facture->code_facture, etc.)
     */
    private function getIdentifierFromModel(string $modelType, $modelId): ?string
    {
        try {
            $model = \App\Services\UuidForeignKeyResolver::findModel($modelType, $modelId);
            if (! $model) {
                return null;
            }

            return $this->getLabelFromModelInstance($model);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Champs d'identification par ressource (nom de table/URL ou type de modèle)
     */
    private function getIdentifierFieldsForResource(?string $resource): array
    {
        $resource = $resource ? str_replace('-', '_', strtolower($resource)) : '';
        $map = [
            'client' => ['nom', 'name', 'code'],
            'clients' => ['nom', 'name', 'code'],
            'facture' => ['code_facture', 'code'],
            'factures' => ['code_facture', 'code'],
            'factureventedirect' => ['code_facture', 'code_proforma', 'code'],
            'livraison' => ['code_livraison', 'code'],
            'livraisons' => ['code_livraison', 'code'],
            'bon_commande' => ['code_bon_commande', 'code'],
            'bons_commande' => ['code_bon_commande', 'code'],
            'boncommande' => ['code_bon_commande', 'code'],
            'proforma' => ['code_proforma', 'code'],
            'proformas' => ['code_proforma', 'code'],
            'creance' => ['code_creance', 'numero', 'code'],
            'creances' => ['code_creance', 'numero', 'code'],
            'mouvement_caisse' => ['reference', 'description', 'id'],
            'mouvements_caisse' => ['reference', 'description', 'id'],
            'bordereaulivraison' => ['numero_bordereau', 'code'],
            'bordereaux' => ['numero_bordereau', 'code'],
            'bordereaux_livraison' => ['numero_bordereau', 'code'],
            'article' => ['libelle', 'designation', 'code', 'name'],
            'articles' => ['libelle', 'designation', 'code', 'name'],
            'login' => ['email', 'name'],
            'agence' => ['nom', 'name', 'code'],
            'agences' => ['nom', 'name', 'code'],
            'commercial' => ['name', 'email'],
            'commerciaux' => ['name', 'email'],
        ];

        return $map[$resource] ?? ['nom', 'name', 'code', 'numero', 'libelle', 'code_facture', 'code_livraison', 'code_bon_commande'];
    }

    /**
     * Extraire un libellé depuis un tableau (old, attributes, data)
     */
    private function getIdentifierFromProperties(?string $resource, array $arr): ?string
    {
        if (empty($arr)) {
            return null;
        }
        $fields = $this->getIdentifierFieldsForResource($resource);
        foreach ($fields as $field) {
            if (isset($arr[$field]) && (string) $arr[$field] !== '') {
                return (string) $arr[$field];
            }
        }

        return null;
    }

    /**
     * Libellé affichable depuis une instance de modèle
     */
    private function getLabelFromModelInstance($model): ?string
    {
        $base = strtolower(class_basename($model));
        $fields = $this->getIdentifierFieldsForResource($base);
        foreach ($fields as $field) {
            if (isset($model->$field) && (string) $model->$field !== '') {
                return (string) $model->$field;
            }
        }

        return 'ID '.$model->id;
    }

    /**
     * Obtenir les actions disponibles
     */
    private function getAvailableActions(): array
    {
        return ActivityLog::select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->map(function ($action) {
                return [
                    'value' => $action,
                    'label' => $this->getActionLabel($action),
                ];
            })
            ->toArray();
    }

    /**
     * Obtenir les ressources disponibles
     */
    private function getAvailableResources(): array
    {
        return ActivityLog::select('resource')
            ->distinct()
            ->whereNotNull('resource')
            ->orderBy('resource')
            ->pluck('resource')
            ->map(function ($resource) {
                return [
                    'value' => $resource,
                    'label' => $this->getResourceLabel($resource),
                ];
            })
            ->toArray();
    }

    /**
     * Obtenir les utilisateurs disponibles
     */
    private function getAvailableUsers(): array
    {
        $columns = \App\Services\UuidForeignKeyResolver::selectColumns('users', ['id', 'uuid', 'name', 'email']);

        return User::select($columns)
            ->orderBy('name')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'uuid' => $user->uuid ?? null,
                    'name' => $user->name,
                    'email' => $user->email,
                ];
            })
            ->toArray();
    }
}
