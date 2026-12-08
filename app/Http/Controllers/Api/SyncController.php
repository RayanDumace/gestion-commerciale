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

        $scope = $this->scopeFromRequest($request);
        $data = $this->syncService->pullChangesSince(
            $request->string('since')->toString() ?: null,
            (int) $request->integer('limit', 100),
            $scope
        );

        return response()->json($data);
    }

    public function snapshot(Request $request): JsonResponse
    {
        $this->authorizeToken($request);

        $scope = $this->scopeFromRequest($request);
        $data = $this->syncService->snapshot(
            $request->string('table')->toString(),
            (int) $request->integer('after_id', 0),
            (int) $request->integer('limit', 200),
            $request->string('since')->toString() ?: null,
            $scope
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

    /**
     * @return array{mode:string,agence_uuids:array<int,string>}
     */
    private function scopeFromRequest(Request $request): array
    {
        $mode = (string) $request->input('scope_mode', 'all');
        $raw = $request->input('agence_uuids', []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        $uuids = is_array($raw) ? array_values(array_filter(array_map(function ($v) {
            if (! is_string($v)) {
                return null;
            }
            $v = strtolower(trim($v));

            return preg_match('/^[0-9a-f-]{36}$/', $v) ? $v : null;
        }, $raw))) : [];

        if ($mode !== 'selected' || $uuids === []) {
            return ['mode' => 'all', 'agence_uuids' => []];
        }

        return ['mode' => 'selected', 'agence_uuids' => array_values(array_unique($uuids))];
    }
}
