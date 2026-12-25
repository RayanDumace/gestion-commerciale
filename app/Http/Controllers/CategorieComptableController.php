<?php

namespace App\Http\Controllers;

use App\Models\CategorieComptable;
use App\Models\CompteStandard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CategorieComptableController extends Controller
{
    public function index(): JsonResponse
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return response()->json([
                'success' => true,
                'data' => $this->defaultSystemCategories(),
                'warning' => 'Migration des catégories comptables non exécutée.',
            ]);
        }

        $this->ensureDefaultSystemCategories();

        return response()->json([
            'success' => true,
            'data' => $this->listeCategories(),
        ]);
    }

    private function ensureDefaultSystemCategories(): void
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return;
        }

        foreach ($this->defaultSystemCategories() as $row) {
            $categorie = CategorieComptable::query()->where('code', $row['code'])->first();

            if (! $categorie) {
                CategorieComptable::query()->create([
                    'code' => $row['code'],
                    'libelle' => $row['libelle'],
                    'nature' => $row['nature'],
                    'compte_base_numero' => $row['compte_base_numero'],
                    'reporter_solde' => false,
                    'saisie_analytique' => false,
                    'is_system' => true,
                    'is_active' => true,
                ]);

                continue;
            }

            if ($categorie->is_system && empty($categorie->compte_base_numero)) {
                $categorie->update(['compte_base_numero' => $row['compte_base_numero']]);
            }
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function defaultSystemCategories(): array
    {
        $now = now()->toIso8601String();
        $defaults = [
            ['code' => 'CL1', 'libelle' => 'Comptes de capitaux', 'nature' => 'passif', 'compte_base_numero' => '10'],
            ['code' => 'CL2', 'libelle' => "Comptes d'immobilisations", 'nature' => 'actif', 'compte_base_numero' => '21'],
            ['code' => 'CL3', 'libelle' => 'Comptes de stocks', 'nature' => 'actif', 'compte_base_numero' => '31'],
            ['code' => 'CL4', 'libelle' => 'Comptes de tiers', 'nature' => 'mixte', 'compte_base_numero' => '40'],
            ['code' => 'CL5', 'libelle' => 'Comptes de trésorerie', 'nature' => 'tresorerie', 'compte_base_numero' => '52'],
            ['code' => 'CL6', 'libelle' => 'Comptes de charges', 'nature' => 'charge', 'compte_base_numero' => '60'],
            ['code' => 'CL7', 'libelle' => 'Comptes de produits', 'nature' => 'produit', 'compte_base_numero' => '70'],
            ['code' => 'CL8', 'libelle' => 'Comptes spéciaux', 'nature' => 'special', 'compte_base_numero' => '81'],
            ['code' => 'CL9', 'libelle' => 'Comptabilité analytique', 'nature' => 'analytique', 'compte_base_numero' => '90'],
            ['code' => 'ACH', 'libelle' => "Comptes d'achats", 'nature' => 'charge', 'compte_base_numero' => '60'],
            ['code' => 'VTE', 'libelle' => 'Comptes de ventes', 'nature' => 'produit', 'compte_base_numero' => '70'],
            ['code' => 'CLT', 'libelle' => 'Comptes clients', 'nature' => 'actif', 'compte_base_numero' => '411'],
            ['code' => 'FRS', 'libelle' => 'Comptes fournisseurs', 'nature' => 'passif', 'compte_base_numero' => '401'],
            ['code' => 'TVA', 'libelle' => 'TVA et taxes', 'nature' => 'mixte', 'compte_base_numero' => '4457'],
            ['code' => 'CAI', 'libelle' => 'Caisse', 'nature' => 'tresorerie', 'compte_base_numero' => '571'],
            ['code' => 'BQE', 'libelle' => 'Banque', 'nature' => 'tresorerie', 'compte_base_numero' => '521'],
            ['code' => 'PER', 'libelle' => 'Personnel et salaires', 'nature' => 'mixte', 'compte_base_numero' => '42'],
            ['code' => 'IMP', 'libelle' => 'Impôts et taxes', 'nature' => 'charge', 'compte_base_numero' => '64'],
            ['code' => 'AMO', 'libelle' => 'Amortissements et provisions', 'nature' => 'charge', 'compte_base_numero' => '28'],
        ];

        return array_values(array_map(fn ($row, $i) => [
            'id' => $i + 1,
            'uuid' => null,
            'code' => $row['code'],
            'libelle' => $row['libelle'],
            'nature' => $row['nature'],
            'compte_base_numero' => $row['compte_base_numero'],
            'compte_base' => null,
            'reporter_solde' => false,
            'saisie_analytique' => false,
            'comptes_count' => 0,
            'is_system' => true,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $defaults, array_keys($defaults)));
    }

    public function suggestion(Request $request): JsonResponse
    {
        $numero = preg_replace('/\D+/', '', (string) $request->query('numero', '')) ?? '';
        $categorie = $this->detecterCategoriePourNumero($numero);

        return response()->json([
            'success' => true,
            'data' => $categorie ? [
                'uuid' => $categorie->uuid,
                'code' => $categorie->code,
                'libelle' => $categorie->libelle,
                'compte_base_numero' => $categorie->compte_base_numero,
                'reporter_solde' => (bool) $categorie->reporter_solde,
                'saisie_analytique' => (bool) $categorie->saisie_analytique,
            ] : null,
        ]);
    }

    private function detecterCategoriePourNumero(string $numero): ?CategorieComptable
    {
        if ($numero === '' || ! Schema::hasTable('categorie_comptables')) {
            return null;
        }

        $this->ensureDefaultSystemCategories();

        $categories = CategorieComptable::query()
            ->where('is_active', true)
            ->whereNotNull('uuid')
            ->orderByDesc('is_system')
            ->orderBy('code')
            ->get();

        $meilleure = null;
        $longueurMeilleure = -1;

        foreach ($categories as $categorie) {
            $base = preg_replace('/\D+/', '', (string) ($categorie->compte_base_numero ?? '')) ?? '';
            if ($base === '') {
                continue;
            }

            if (str_starts_with($numero, $base) && strlen($base) > $longueurMeilleure) {
                $meilleure = $categorie;
                $longueurMeilleure = strlen($base);
            }
        }

        if ($meilleure) {
            return $meilleure;
        }

        foreach ($this->reglesAffectationParDefaut() as $prefixe => $code) {
            if (str_starts_with($numero, (string) $prefixe)) {
                return $categories->firstWhere('code', $code);
            }
        }

        return null;
    }

    /**
     * @return array<string,string>
     */
    private function reglesAffectationParDefaut(): array
    {
        return [
            '60' => 'ACH',
            '70' => 'VTE',
            '41' => 'CLT',
            '40' => 'FRS',
            '44' => 'TVA',
            '57' => 'CAI',
            '52' => 'BQE',
            '42' => 'PER',
            '64' => 'IMP',
            '28' => 'AMO',
            '1' => 'CL1',
            '2' => 'CL2',
            '3' => 'CL3',
            '4' => 'CL4',
            '5' => 'CL5',
            '6' => 'CL6',
            '7' => 'CL7',
            '8' => 'CL8',
            '9' => 'CL9',
        ];
    }

    private function listeCategories()
    {
        return CategorieComptable::query()
            ->with(['compteBase:id,numero,libelle'])
            ->withCount('comptes')
            ->orderByDesc('is_system')
            ->orderBy('code')
            ->get();
    }

    private function chargerCategorie(CategorieComptable $categorieComptable): CategorieComptable
    {
        return $categorieComptable->fresh()
            ->load(['compteBase:id,numero,libelle'])
            ->loadCount('comptes');
    }

    public function store(Request $request): JsonResponse
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:categorie_comptables,code'],
            'libelle' => ['required', 'string', 'max:150'],
            'nature' => ['nullable', 'string', 'max:30'],
            'compte_base_numero' => ['nullable', 'string', 'max:20', Rule::exists('comptes_standards', 'numero')],
            'reporter_solde' => ['nullable', 'boolean'],
            'saisie_analytique' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $item = CategorieComptable::create([
            'code' => strtoupper(trim($validated['code'])),
            'libelle' => trim($validated['libelle']),
            'nature' => $validated['nature'] ?? null,
            'compte_base_numero' => $validated['compte_base_numero'] ?? null,
            'reporter_solde' => (bool) ($validated['reporter_solde'] ?? false),
            'saisie_analytique' => (bool) ($validated['saisie_analytique'] ?? false),
            'is_active' => $validated['is_active'] ?? true,
            'is_system' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Catégorie comptable créée.',
            'data' => $this->chargerCategorie($item),
        ], 201);
    }

    public function update(Request $request, CategorieComptable $categorieComptable): JsonResponse
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        if ($categorieComptable->is_system) {
            $validated = $request->validate([
                'compte_base_numero' => ['nullable', 'string', 'max:20', Rule::exists('comptes_standards', 'numero')],
                'reporter_solde' => ['nullable', 'boolean'],
                'saisie_analytique' => ['nullable', 'boolean'],
            ]);

            $codeEnvoye = $request->filled('code') ? strtoupper(trim((string) $request->input('code'))) : $categorieComptable->code;
            $libelleEnvoye = $request->filled('libelle') ? trim((string) $request->input('libelle')) : $categorieComptable->libelle;
            $natureEnvoyee = $request->has('nature') ? ($request->input('nature') ?: null) : $categorieComptable->nature;
            $actifEnvoye = $request->has('is_active') ? (bool) $request->input('is_active') : $categorieComptable->is_active;

            if (
                $codeEnvoye !== $categorieComptable->code
                || $libelleEnvoye !== $categorieComptable->libelle
                || $natureEnvoyee !== $categorieComptable->nature
                || $actifEnvoye !== $categorieComptable->is_active
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Les catégories comptables système ne peuvent pas être modifiées en dehors de leur compte de base et de leurs caractéristiques.',
                ], 422);
            }

            $modifications = [];
            if ($request->has('compte_base_numero')) {
                $modifications['compte_base_numero'] = $validated['compte_base_numero'] ?? null;
            }
            if ($request->has('reporter_solde')) {
                $modifications['reporter_solde'] = (bool) ($validated['reporter_solde'] ?? false);
            }
            if ($request->has('saisie_analytique')) {
                $modifications['saisie_analytique'] = (bool) ($validated['saisie_analytique'] ?? false);
            }

            DB::transaction(function () use ($categorieComptable, $modifications): void {
                if ($modifications !== []) {
                    $categorieComptable->update($modifications);
                }

                $this->propagerCaracteristiquesAuxComptes($categorieComptable);
            });

            return response()->json([
                'success' => true,
                'message' => 'Paramètres de la catégorie système mis à jour.',
                'data' => $this->chargerCategorie($categorieComptable),
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('categorie_comptables', 'code')->ignore($categorieComptable->id)],
            'libelle' => ['required', 'string', 'max:150'],
            'nature' => ['nullable', 'string', 'max:30'],
            'compte_base_numero' => ['nullable', 'string', 'max:20', Rule::exists('comptes_standards', 'numero')],
            'reporter_solde' => ['nullable', 'boolean'],
            'saisie_analytique' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($categorieComptable, $validated): void {
            $categorieComptable->update([
                'code' => strtoupper(trim($validated['code'])),
                'libelle' => trim($validated['libelle']),
                'nature' => $validated['nature'] ?? null,
                'compte_base_numero' => $validated['compte_base_numero'] ?? null,
                'reporter_solde' => (bool) ($validated['reporter_solde'] ?? $categorieComptable->reporter_solde),
                'saisie_analytique' => (bool) ($validated['saisie_analytique'] ?? $categorieComptable->saisie_analytique),
                'is_active' => $validated['is_active'] ?? $categorieComptable->is_active,
            ]);

            $this->propagerCaracteristiquesAuxComptes($categorieComptable);
        });

        return response()->json([
            'success' => true,
            'message' => 'Catégorie comptable mise à jour.',
            'data' => $this->chargerCategorie($categorieComptable),
        ]);
    }

    private function propagerCaracteristiquesAuxComptes(CategorieComptable $categorieComptable): void
    {
        CompteStandard::query()
            ->where('categorie_comptable_uuid', $categorieComptable->uuid)
            ->update([
                'reporter_solde' => (bool) $categorieComptable->reporter_solde,
                'saisie_analytique' => (bool) $categorieComptable->saisie_analytique,
            ]);
    }

    public function destroy(CategorieComptable $categorieComptable): JsonResponse
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        if ($categorieComptable->is_system) {
            return response()->json([
                'success' => false,
                'message' => 'Les catégories comptables système ne peuvent pas être supprimées.',
            ], 422);
        }

        CompteStandard::query()
            ->where('categorie_comptable_uuid', $categorieComptable->uuid)
            ->update(['categorie_comptable_uuid' => null]);

        $categorieComptable->delete();

        return response()->json(['success' => true, 'message' => 'Catégorie comptable supprimée.']);
    }

    public function reinitialiser(): JsonResponse
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        DB::transaction(function (): void {
            CategorieComptable::query()->where('is_system', false)->delete();

            $categories = [];
            foreach ($this->defaultSystemCategories() as $row) {
                $categorie = CategorieComptable::query()->updateOrCreate(
                    ['code' => $row['code']],
                    [
                        'libelle' => $row['libelle'],
                        'nature' => $row['nature'],
                        'compte_base_numero' => $row['compte_base_numero'],
                        'reporter_solde' => false,
                        'saisie_analytique' => false,
                        'is_system' => true,
                        'is_active' => true,
                    ]
                );
                $categories[$row['code']] = $categorie;
            }

            $this->reinitialiserRattachementsComptes($categories);
        });

        return response()->json([
            'success' => true,
            'message' => 'Catégories comptables et rattachements réinitialisés aux paramètres par défaut.',
            'data' => $this->listeCategories(),
        ]);
    }

    /**
     * @param  array<string,CategorieComptable>  $categories
     */
    private function reinitialiserRattachementsComptes(array $categories): void
    {
        $rules = $this->reglesAffectationParDefaut();
        $groupes = [];

        $numeros = CompteStandard::query()
            ->orderBy('numero')
            ->pluck('numero');

        foreach ($numeros as $numero) {
            $codeTrouve = null;
            foreach ($rules as $prefixe => $code) {
                if (str_starts_with((string) $numero, (string) $prefixe)) {
                    $codeTrouve = $code;
                    break;
                }
            }

            $uuid = $codeTrouve ? ($categories[$codeTrouve]->uuid ?? null) : null;
            $groupes[$uuid ?? ''][] = (string) $numero;
        }

        CompteStandard::query()->update([
            'categorie_comptable_uuid' => null,
            'reporter_solde' => false,
            'saisie_analytique' => false,
        ]);

        $categoriesParUuid = [];
        foreach ($categories as $categorie) {
            $categoriesParUuid[$categorie->uuid] = $categorie;
        }

        foreach ($groupes as $uuid => $comptes) {
            if ($uuid === '') {
                continue;
            }

            $categorie = $categoriesParUuid[$uuid] ?? null;

            foreach (array_chunk($comptes, 500) as $chunk) {
                CompteStandard::query()
                    ->whereIn('numero', $chunk)
                    ->update([
                        'categorie_comptable_uuid' => $uuid,
                        'reporter_solde' => (bool) ($categorie->reporter_solde ?? false),
                        'saisie_analytique' => (bool) ($categorie->saisie_analytique ?? false),
                    ]);
            }
        }
    }

    public function comptes(CategorieComptable $categorieComptable): JsonResponse
    {
        $comptes = CompteStandard::query()
            ->where('categorie_comptable_uuid', $categorieComptable->uuid)
            ->orderBy('numero')
            ->get(['id', 'uuid', 'numero', 'libelle', 'type', 'niveau', 'categorie_comptable_uuid']);

        return response()->json([
            'success' => true,
            'data' => $comptes,
            'categorie' => $this->chargerCategorie($categorieComptable),
        ]);
    }

    public function synchroniserComptes(Request $request, CategorieComptable $categorieComptable): JsonResponse
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des catégories comptables (php artisan migrate).'], 422);
        }

        $validated = $request->validate([
            'numeros' => ['present', 'array'],
            'numeros.*' => ['string', 'max:20', Rule::exists('comptes_standards', 'numero')],
        ]);

        $numeros = array_values(array_unique(array_map(
            fn ($numero): string => trim((string) $numero),
            $validated['numeros']
        )));

        DB::transaction(function () use ($categorieComptable, $numeros): void {
            $requeteDetachement = CompteStandard::query()
                ->where('categorie_comptable_uuid', $categorieComptable->uuid);

            if (count($numeros) > 0) {
                $requeteDetachement->whereNotIn('numero', $numeros);
            }

            $requeteDetachement->update(['categorie_comptable_uuid' => null]);

            if (count($numeros) > 0) {
                CompteStandard::query()
                    ->whereIn('numero', $numeros)
                    ->update([
                        'categorie_comptable_uuid' => $categorieComptable->uuid,
                        'reporter_solde' => (bool) $categorieComptable->reporter_solde,
                        'saisie_analytique' => (bool) $categorieComptable->saisie_analytique,
                    ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Comptes rattachés à la catégorie mis à jour.',
            'data' => CompteStandard::query()
                ->where('categorie_comptable_uuid', $categorieComptable->uuid)
                ->orderBy('numero')
                ->get(['id', 'uuid', 'numero', 'libelle', 'type', 'niveau', 'categorie_comptable_uuid']),
            'categorie' => $this->chargerCategorie($categorieComptable),
        ]);
    }
}
