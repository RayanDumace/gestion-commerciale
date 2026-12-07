<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ParametreSociete;
use App\Models\User;
use App\Services\DatabaseConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private DatabaseConfigService $databaseConfigService
    ) {}

    /**
     * Show the login page.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        // Vérifier la connexion à la base de données
        $dbError = null;
        $dbConfig = null;
        $isOnline = false;
        $entrepriseNom = null;

        // Récupérer la configuration actuelle AVANT de tester la connexion
        try {
            $dbConfig = $this->databaseConfigService->getConfig();
        } catch (\Exception $e) {
            $dbConfig = [
                'type' => 'sqlite',
                'host' => null,
                'port' => null,
                'database' => null,
                'username' => null,
            ];
        }

        // Vérifier quelle connexion est réellement utilisée (pas juste le type dans le JSON)
        $actualConnection = config('database.default', 'sqlite');
        $configType = $dbConfig['type'] ?? 'sqlite';

        // isOnline est true seulement si :
        // 1. Le type dans le JSON est mysql ET
        // 2. La connexion par défaut est vraiment mysql (pas un fallback vers SQLite)
        $isOnline = ($configType === 'mysql' && $actualConnection === 'mysql');

        // Log pour déboguer
        \Log::info('Login page - DB status check', [
            'config_type' => $configType,
            'actual_connection' => $actualConnection,
            'is_online' => $isOnline,
        ]);

        try {
            // Tenter de compter les utilisateurs pour vérifier la connexion
            $userCount = User::count();

            // Si on arrive ici, la connexion fonctionne
            // Mais on a déjà déterminé isOnline en vérifiant la connexion réelle
        } catch (\Illuminate\Database\QueryException $e) {
            // Erreur de connexion à la base de données
            \Log::error('Erreur DB sur la page de connexion', [
                'message' => $e->getMessage(),
                'connection' => config('database.default'),
                'sqlite_path' => config('database.connections.sqlite.database'),
                'sqlite_exists' => is_file((string) config('database.connections.sqlite.database')),
            ]);
            $dbError = $this->extractDbErrorMessage($e);
            // Si la connexion échoue, on est forcément hors ligne
            $isOnline = false;
        } catch (\Exception $e) {
            // Autre type d'erreur
            \Log::error('Erreur sur la page de connexion', [
                'message' => $e->getMessage(),
                'connection' => config('database.default'),
                'sqlite_path' => config('database.connections.sqlite.database'),
            ]);
            $dbError = 'Erreur de connexion à la base de données : '.$e->getMessage();
            // En cas d'erreur, on est hors ligne
            $isOnline = false;
        }

        // Si aucun utilisateur n'existe et qu'il n'y a pas d'erreur DB, rediriger vers la page d'enregistrement
        if (! $dbError) {
            try {
                if (User::count() === 0) {
                    return redirect()->route('register');
                }
            } catch (\Exception $e) {
                // Si on ne peut pas compter les utilisateurs, on continue quand même
            }
        }

        if (! $dbError) {
            try {
                if (Schema::hasTable('parametre_societes')) {
                    $entrepriseNom = ParametreSociete::query()->first()?->nom;
                }
            } catch (\Exception $e) {
                $entrepriseNom = null;
            }
        }

        return Inertia::render('auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => $request->session()->get('status'),
            'dbError' => $dbError,
            'dbConfig' => $dbConfig,
            'isOnline' => $isOnline,
            'entrepriseNom' => $entrepriseNom,
        ]);
    }

    /**
     * Extraire un message d'erreur lisible depuis l'exception de base de données
     */
    private function extractDbErrorMessage(\Illuminate\Database\QueryException $e): string
    {
        $message = $e->getMessage();

        // Messages d'erreur courants
        if (str_contains($message, 'Access denied')) {
            return 'Accès refusé à la base de données. Vérifiez vos identifiants.';
        }

        if (str_contains($message, 'Connection refused') || str_contains($message, 'Connection timed out')) {
            return 'Impossible de se connecter au serveur de base de données. Vérifiez votre connexion réseau.';
        }

        if (str_contains($message, 'Unknown database')) {
            return 'La base de données spécifiée n\'existe pas.';
        }

        if (str_contains($message, 'using password: NO')) {
            return 'Mot de passe requis pour la connexion à la base de données.';
        }

        if (str_contains($message, 'unable to open database file')) {
            $path = (string) config('database.connections.sqlite.database');

            return "Impossible d'ouvrir le fichier SQLite ({$path}). Vérifiez les droits d'accès au dossier.";
        }

        if (str_contains($message, 'database is locked') || str_contains($message, 'disk I/O error') || str_contains($message, 'readonly')) {
            return 'La base SQLite est verrouillée ou inaccessible. Fermez les autres instances de l\'application puis réessayez.';
        }

        if (str_contains($message, 'no such table')) {
            $path = (string) config('database.connections.sqlite.database');

            return "Base de données trouvée mais incomplète ({$path}). Les migrations n'ont pas été appliquées.";
        }

        // Message générique
        if (config('app.debug')) {
            return 'Erreur de connexion à la base de données : '.$message;
        }

        return 'Erreur de connexion à la base de données. Veuillez configurer les paramètres de connexion.';
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('accueil', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
