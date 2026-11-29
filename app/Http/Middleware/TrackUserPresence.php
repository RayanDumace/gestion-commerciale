<?php

namespace App\Http\Middleware;

use App\Services\UserPresenceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackUserPresence
{
    public function __construct(private UserPresenceService $presence) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! Schema::hasTable('user_presences')) {
            return $next($request);
        }

        $sessionId = $request->session()->getId();
        $userId = $request->user()?->id;

        if ($userId) {
            $this->presence->touch($request);
        }

        $response = $next($request);
        $currentUserId = $request->user()?->id;

        if ($sessionId !== $request->session()->getId() || $userId !== $currentUserId) {
            $this->presence->forget($sessionId);

            if ($currentUserId) {
                $request->session()->forget('presence_connected_at');
                $this->presence->touch($request);
            }
        }

        return $response;
    }
}
