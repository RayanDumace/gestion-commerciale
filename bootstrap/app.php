<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\PublishDataChanges;
use App\Services\UuidRouteBinding;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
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
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\TrackUserPresence::class,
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
