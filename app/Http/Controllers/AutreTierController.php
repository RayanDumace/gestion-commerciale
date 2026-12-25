<?php

namespace App\Http\Controllers;

use App\Http\Requests\AutreTierRequest;
use App\Models\AutreTier;
use Illuminate\Http\JsonResponse;

class AutreTierController extends Controller
{
    public function index(): JsonResponse
    {
        $items = AutreTier::query()->orderBy('nom')->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function store(AutreTierRequest $request): JsonResponse
    {
        $item = AutreTier::create($request->validated());

        return response()->json(['success' => true, 'data' => $item], 201);
    }

    public function show(AutreTier $autreTier): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $autreTier]);
    }

    public function update(AutreTierRequest $request, AutreTier $autreTier): JsonResponse
    {
        $autreTier->update($request->validated());

        return response()->json(['success' => true, 'data' => $autreTier->fresh()]);
    }

    public function destroy(AutreTier $autreTier): JsonResponse
    {
        $autreTier->delete();

        return response()->json(['success' => true]);
    }
}
