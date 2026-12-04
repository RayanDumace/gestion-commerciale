<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Logger seulement les requêtes authentifiées et non-GET (ou GET importantes)
        if (Auth::check() && $this->shouldLog($request)) {
            $this->logActivity($request, $response);
        }

        return $response;
    }

    /**
     * Déterminer si la requête doit être loggée
     */
    private function shouldLog(Request $request): bool
    {
        if ($request->routeIs('presence.heartbeat', 'online-users.index', 'online-users.roles', 'online-users.roles.update')) {
            return false;
        }

        // Bruit technique : présence, synchronisation, préférences d'interface, recherche, consultation des logs
        $ignoredPaths = [
            'api/presence',
            'api/online-users',
            'api/security/activity-logs',
            'api/database-settings',
            'api/sync',
            'api/notifications',
            'api/preferences',
            'api/search',
        ];
        foreach ($ignoredPaths as $ignoredPath) {
            if (str_starts_with(trim($request->path(), '/'), $ignoredPath)) {
                return false;
            }
        }

        // Ne pas logger les requêtes AJAX pour les filtres/recherches
        if ($request->ajax() && $request->isMethod('GET')) {
            return false;
        }

        // Ne pas logger les exports qui ont déjà leur propre système de logging avec code_document
        if (str_contains($request->path(), '/export')) {
            return false;
        }

        // Ne pas logger les créations (POST store) : les contrôleurs loguent avec le modèle pour afficher le numéro
        $path = trim($request->path(), '/');
        $skipPostPaths = ['livraisons', 'bordereaux-livraison', 'api/bons-commande', 'api/new-proformas', 'proforma'];
        if ($request->isMethod('POST')) {
            foreach ($skipPostPaths as $skipPath) {
                if (str_starts_with($path, $skipPath)) {
                    return false;
                }
            }
        }

        // Ne pas logger les modifications (PUT/PATCH) sur clients, livraisons, bordereaux, bons-commande, proformas :
        // les contrôleurs loguent avec le modèle (nom client, code livraison, etc.)
        if ($request->isMethod('PUT') || $request->isMethod('PATCH')) {
            $pathLower = strtolower($path);
            if (str_contains($pathLower, 'clients')
                || str_contains($pathLower, 'livraisons')
                || str_contains($pathLower, 'bordereaux')
                || str_contains($pathLower, 'bons-commande')
                || str_contains($pathLower, 'new-proformas')
                || str_contains($pathLower, 'proforma')) {
                return false;
            }
        }

        // Logger toutes les actions non-GET
        if (! $request->isMethod('GET')) {
            return true;
        }

        // Logger certains GET importants
        $importantRoutes = [
            'report',
            'download',
            'gestion-acces',
            'utilisateurs',
            'commerciaux',
            'vendeurs',
            'caissiers',
        ];

        foreach ($importantRoutes as $route) {
            if (str_contains($request->path(), $route)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Logger l'activité
     */
    private function logActivity(Request $request, Response $response): void
    {
        try {
            $action = $this->getActionFromRequest($request);
            $resource = $this->getResourceFromRequest($request);
            $description = $this->generateDescription($request, $action, $resource);

            ActivityLog::log(
                action: $action,
                user: Auth::user(),
                description: $description,
                properties: $this->getPropertiesFromRequest($request),
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
                route: $request->route()?->getName(),
                method: $request->method(),
                resource: $resource === 'unknown' ? null : $resource,
            );
        } catch (\Exception $e) {
            // Ne pas faire échouer la requête si le logging échoue
            \Log::error('Erreur lors du logging d\'activité: '.$e->getMessage());
        }
    }

    /**
     * Obtenir l'action depuis la requête
     */
    private function getActionFromRequest(Request $request): string
    {
        if ($request->routeIs('login')) {
            return 'logged_in';
        }

        if ($request->routeIs('logout')) {
            return 'logged_out';
        }

        return match ($request->method()) {
            'POST' => 'created',
            'PUT', 'PATCH' => 'updated',
            'DELETE' => 'deleted',
            'GET' => 'viewed',
            default => 'accessed',
        };
    }

    /**
     * Obtenir la ressource depuis la requête
     */
    private function getResourceFromRequest(Request $request): string
    {
        if ($request->routeIs('login', 'logout')) {
            return 'user';
        }

        $path = $request->path();

        // Extraire la ressource depuis le chemin
        $segments = explode('/', $path);

        // Ignorer les segments vides et les préfixes
        $resource = collect($segments)
            ->reject(fn ($segment) => empty($segment) || in_array($segment, ['api', 'admin']))
            ->first();

        return $resource ?? 'unknown';
    }

    /**
     * Générer une description de l'action
     */
    private function generateDescription(Request $request, string $action, string $resource): string
    {
        $user = Auth::user();
        $userName = $user->name;

        if ($action === 'logged_in') {
            return "{$userName} s'est connecté au système";
        }

        if ($action === 'logged_out') {
            return "{$userName} s'est déconnecté du système";
        }

        $resourceName = ucfirst(str_replace('-', ' ', $resource));

        $actionMap = [
            'created' => 'a créé',
            'updated' => 'a modifié',
            'deleted' => 'a supprimé',
            'viewed' => 'a consulté',
            'accessed' => 'a accédé à',
        ];

        $actionText = $actionMap[$action] ?? $action;

        return "{$userName} {$actionText} {$resourceName}";
    }

    /**
     * Obtenir les propriétés depuis la requête
     */
    private function getPropertiesFromRequest(Request $request): array
    {
        $properties = [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ];

        // Ajouter les données sensibles seulement pour les actions importantes
        if (! $request->isMethod('GET')) {
            $data = $request->except(['password', 'password_confirmation', '_token']);

            // Limiter la taille des données loggées
            if (strlen(json_encode($data)) > 1000) {
                $properties['data_size'] = strlen(json_encode($data)).' bytes';
                $properties['data_keys'] = array_keys($data);
            } else {
                $properties['data'] = $data;
            }
        }

        return $properties;
    }
}
