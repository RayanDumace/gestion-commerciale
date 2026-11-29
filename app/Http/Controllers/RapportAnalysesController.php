<?php

namespace App\Http\Controllers;

use App\Http\Requests\RapportAnalysesRequest;
use App\Services\RapportAnalysesService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class RapportAnalysesController extends Controller
{
    public function __construct(private readonly RapportAnalysesService $service) {}

    public function index(): Response
    {
        return Inertia::render('viewsExSafe/RapportAnalyses', [
            'types' => $this->service->types(),
        ]);
    }

    public function types(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'types' => $this->service->types(),
        ]);
    }

    public function show(RapportAnalysesRequest $request, string $type): JsonResponse
    {
        $rapport = $this->service->generer($type, $request->filtres());

        return response()->json($rapport, $rapport['success'] ? 200 : 404);
    }
}
