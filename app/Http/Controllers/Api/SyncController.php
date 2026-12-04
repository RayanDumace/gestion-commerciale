<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Sync\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function __construct(private SyncService $syncService) {}

    public function push(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $accepted = $this->syncService->acceptPush($request->input('changes', []));

        return response()->json(['accepted' => $accepted]);
    }

    public function pull(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $data = $this->syncService->pullChangesSince(
            $request->string('since')->toString() ?: null,
            (int) $request->integer('limit', 100)
        );

        return response()->json($data);
    }

    public function snapshot(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $data = $this->syncService->snapshot(
            $request->string('table')->toString(),
            (int) $request->integer('after_id', 0),
            (int) $request->integer('limit', 200),
            $request->string('since')->toString() ?: null
        );

        return response()->json($data);
    }

    private function authorizeToken(Request $request): void
    {
        $expected = $this->syncService->remoteToken();
        $provided = (string) $request->bearerToken();

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            abort(401, 'Invalid sync token.');
        }
    }
}
