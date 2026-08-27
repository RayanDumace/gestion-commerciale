<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // Vérifier si l'utilisateur est authentifié
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Non authentifié',
                    'error' => 'Unauthenticated'
                ], 401);
            }

            return redirect()->route('login');
        }

        $user = Auth::user();

        // Les super admins ont accès à tout
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Vérifier si l'utilisateur a un des rôles requis
        $hasRequiredRole = false;
        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                $hasRequiredRole = true;
                break;
            }
        }

        if (!$hasRequiredRole) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Accès refusé. Rôles requis : ' . implode(', ', $roles),
                    'error' => 'Forbidden'
                ], 403);
            }

            // Redirection vers une page d'erreur ou accueil
            return redirect()->route('accueil')->with('error',
                'Accès refusé. Vous n\'avez pas les rôles nécessaires pour accéder à cette ressource.'
            );
        }

        return $next($request);
    }
}
