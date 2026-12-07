<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        // Gérer l'utilisateur de manière sécurisée
        $user = null;
        if ($request->user()) {
            try {
                $user = $request->user()->load('authenticatable');
            } catch (\Exception $e) {
                // Si le chargement de la relation échoue, utiliser l'utilisateur sans la relation
                $user = $request->user();
            }
        }

        $appVersion = (string) config('nativephp.version', '1.0.0');
        $versionParts = explode('.', $appVersion);

        $shared = [
            ...parent::share($request),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'name' => config('app.name'),
            'appVersion' => $appVersion,
            'appVersionShort' => implode('.', array_slice($versionParts, 0, 2)),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user,
                'is_supervisor' => fn (): bool => $request->user()?->isSupervisor() ?? false,
                'can_view_online_users' => fn (): bool => $request->user()
                    ? app(\App\Services\OnlineUsersVisibilityService::class)->canView($request->user())
                    : false,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];

        // Ne charger Ziggy que pour les requêtes non-API
        if (! $request->is('api/*')) {
            $shared['ziggy'] = [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ];
        }

        return $shared;
    }

    /**
     * Sets the root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     */
    public function rootView(Request $request): string
    {
        return parent::rootView($request);
    }
}
