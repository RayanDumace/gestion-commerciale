<?php

namespace App\Http\Controllers;

use App\Models\CategorieComptable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategorieComptableController extends Controller
{
    public function index(): JsonResponse
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('categorie_comptables')) {
            return response()->json([
                'success' => true,
                'data' => $this->defaultSystemCategories(),
                'warning' => 'Migration des catégories comptables non exécutée.',
            ]);
        }

        $this->ensureDefaultSystemCategories();

        $items = CategorieComptable::query()
            ->orderByDesc('is_system')
            ->orderBy('code')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    private function ensureDefaultSystemCategories(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('categorie_comptables')) {
            return;
        }
        $now = now();
        foreach ($this->defaultSystemCategories() as $row) {
            $exists = CategorieComptable::query()->where('code', $row['code'])->exists();
            if ($exists) {
                continue;
            }
            CategorieComptable::query()->create([
                'code' => $row['code'],
                'libelle' => $row['libelle'],
                'nature' => $row['nature'],
                'is_system' => true,
                'is_active' => true,
            ]);
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function defaultSystemCategories(): array
    {
        $now = now()->toIso8601String();
        $defaults = [
            ['code' => 'CL1', 'libelle' => 'Comptes de capitaux', 'nature' => 'passif'],
            ['code' => 'CL2', 'libelle' => "Comptes d'immobilisations", 'nature' => 'actif'],
            ['code' => 'CL3', 'libelle' => 'Comptes de stocks', 'nature' => 'actif'],
            ['code' => 'CL4', 'libelle' => 'Comptes de tiers', 'nature' => 'mixte'],
            ['code' => 'CL5', 'libelle' => 'Comptes de trésorerie', 'nature' => 'tresorerie'],
            ['code' => 'CL6', 'libelle' => 'Comptes de charges', 'nature' => 'charge'],
            ['code' => 'CL7', 'libelle' => 'Comptes de produits', 'nature' => 'produit'],
            ['code' => 'CL8', 'libelle' => 'Comptes spéciaux', 'nature' => 'special'],
            ['code' => 'CL9', 'libelle' => 'Comptabilité analytique', 'nature' => 'analytique'],
            ['code' => 'ACH', 'libelle' => "Comptes d'achats", 'nature' => 'charge'],
            ['code' => 'VTE', 'libelle' => 'Comptes de ventes', 'nature' => 'produit'],
            ['code' => 'CLT', 'libelle' => 'Comptes clients', 'nature' => 'actif'],
            ['code' => 'FRS', 'libelle' => 'Comptes fournisseurs', 'nature' => 'passif'],
            ['code' => 'TVA', 'libelle' => 'TVA et taxes', 'nature' => 'mixte'],
            ['code' => 'CAI', 'libelle' => 'Caisse', 'nature' => 'tresorerie'],
            ['code' => 'BQE', 'libelle' => 'Banque', 'nature' => 'tresorerie'],
            ['code' => 'PER', 'libelle' => 'Personnel et salaires', 'nature' => 'mixte'],
            ['code' => 'IMP', 'libelle' => 'Impôts et taxes', 'nature' => 'charge'],
            ['code' => 'AMO', 'libelle' => 'Amortissements et provisions', 'nature' => 'charge'],
        ];

        return array_values(array_map(fn ($row, $i) => [
            'id' => $i + 1,
            'uuid' => null,
            'code' => $row['code'],
            'libelle' => $row['libelle'],
            'nature' => $row['nature'],
            'is_system' => true,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $defaults, array_keys($defaults)));
    }

    public function store(Request $request): JsonResponse
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:categorie_comptables,code'],
            'libelle' => ['required', 'string', 'max:150'],
            'nature' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $item = CategorieComptable::create([
            'code' => strtoupper(trim($validated['code'])),
            'libelle' => trim($validated['libelle']),
            'nature' => $validated['nature'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'is_system' => false,
        ]);

        return response()->json(['success' => true, 'message' => 'Catégorie comptable créée.', 'data' => $item], 201);
    }

    public function update(Request $request, CategorieComptable $categorieComptable): JsonResponse
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        if ($categorieComptable->is_system) {
            return response()->json([
                'success' => false,
                'message' => 'Les catégories comptables système ne peuvent pas être modifiées.',
            ], 422);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('categorie_comptables', 'code')->ignore($categorieComptable->id)],
            'libelle' => ['required', 'string', 'max:150'],
            'nature' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $categorieComptable->update([
            'code' => strtoupper(trim($validated['code'])),
            'libelle' => trim($validated['libelle']),
            'nature' => $validated['nature'] ?? null,
            'is_active' => $validated['is_active'] ?? $categorieComptable->is_active,
        ]);

        return response()->json(['success' => true, 'message' => 'Catégorie comptable mise à jour.', 'data' => $categorieComptable->fresh()]);
    }

    public function destroy(CategorieComptable $categorieComptable): JsonResponse
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        if ($categorieComptable->is_system) {
            return response()->json([
                'success' => false,
                'message' => 'Les catégories comptables système ne peuvent pas être supprimées.',
            ], 422);
        }

        $categorieComptable->delete();

        return response()->json(['success' => true, 'message' => 'Catégorie comptable supprimée.']);
    }
}
