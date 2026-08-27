<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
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

        // Plusieurs permissions possibles (OR) : "perm1|perm2|perm3"
        $permissions = array_map('trim', explode('|', $permission));
        $hasAny = collect($permissions)->contains(fn (string $p) => $user->hasPermission($p));

        if (!$hasAny) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Accès refusé. Permission(s) requise(s) : ' . implode(', ', $permissions),
                    'error' => 'Forbidden'
                ], 403);
            }

            // Redirection vers une page d'erreur ou accueil
            return redirect()->route('accueil')->with('error',
                'Accès refusé. Vous n\'avez pas les permissions nécessaires pour accéder à cette ressource.'
            );
        }

        return $next($request);
    }
}
