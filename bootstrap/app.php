<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\PublishDataChanges;
use App\Services\UuidRouteBinding;
use App\Support\CachePath;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Support\Env;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->validateCsrfTokens(except: [
            'api/sync/push',
            'api/sync/pull',
            'api/sync/snapshot',
            'api/license/request',
            'api/license/activate',
            'api/license/validate',
            'api/license/deactivate',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\TrackUserPresence::class,
            \App\Http\Middleware\EnsureDesktopLicenseActivated::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            LogActivity::class, // Logger toutes les activités
            PublishDataChanges::class, // Indiquer aux fenêtres les données modifiées
        ]);

        // Enregistrer les middlewares personnalisés
        $middleware->alias([
            'permission' => CheckPermission::class,
            'role' => CheckRole::class,
            'log.activity' => LogActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->booted(fn () => UuidRouteBinding::register())
    ->create();

// Sous Windows, Laravel ne reconnaît pas "C:\..." comme un chemin absolu et
// préfixe les caches avec le dossier de l'application (Program Files, non
// inscriptible). On déclare le lecteur pour que les chemins fournis par
// NativePHP soient utilisés tels quels.
foreach (['APP_PACKAGES_CACHE', 'APP_CONFIG_CACHE', 'APP_ROUTES_CACHE', 'APP_SERVICES_CACHE', 'APP_EVENTS_CACHE'] as $cacheKey) {
    $drivePrefix = CachePath::windowsDrivePrefix(Env::get($cacheKey));

    if ($drivePrefix !== null) {
        $app->addAbsoluteCachePathPrefix($drivePrefix);

        break;
    }
}

return $app;
