<?php

namespace App\Http\Middleware;

use App\Services\LicenseClientService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDesktopLicenseActivated
{
    public function __construct(private LicenseClientService $licenseClient) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->licenseClient->isDesktop()) {
            return $next($request);
        }

        if ($request->routeIs('license.*')) {
            return $next($request);
        }

        if ($request->is('up', 'storage/*', 'build/*', 'assets/*')) {
            return $next($request);
        }

        $access = $this->licenseClient->checkAccess();

        if ($access['allowed']) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $access['message'],
                'reason' => $access['reason'],
            ], 403);
        }

        return redirect()->route('license.activation.show')
            ->with('license_error', $access['message'])
            ->with('license_reason', $access['reason']);
    }
}
