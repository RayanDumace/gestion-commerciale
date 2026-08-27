<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class HandleCSRFErrors
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Si c'est une requête AJAX et qu'il y a une erreur CSRF
        if ($request->ajax() && $response->getStatusCode() === 419) {
            // Régénérer le token CSRF
            $newToken = csrf_token();

            return response()->json([
                'error' => 'CSRF token mismatch',
                'new_token' => $newToken,
                'message' => 'Token CSRF rafraîchi'
            ], 419);
        }

        return $response;
    }
}
