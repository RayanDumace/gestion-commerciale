<?php

namespace App\Http\Controllers;

use App\Models\CompteComptableTresorerie;
use App\Models\CompteStandard;
use App\Models\JournalComptable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JournalComptableController extends Controller
{
    private const TYPES = ['achats', 'ventes', 'banque', 'caisse', 'operations_diverses', 'paie', 'a_nouveaux', 'general'];

    private const MODES_CONTREPARTIE = ['centralisee', 'detaillee', 'aucune'];

    private const RAPPROCHEMENT_SUR = ['tresorerie', 'contrepartie', 'dedie'];

    private const NUMEROTATIONS = ['continue', 'annuelle', 'mensuelle', 'libre', 'aucune'];

    public function index(): JsonResponse
    {
        if (! Schema::hasTable('journal_comptables')) {
            return response()->json([
                'success' => true,
                'data' => $this->defaultSystemJournals(),
                'warning' => 'Migration des journaux comptables non exécutée.',
            ]);
        }

        if (! $this->accountingOptionsReady()) {
            return response()->json([
                'success' => true,
                'data' => JournalComptable::query()->orderByDesc('is_system')->orderBy('code')->get(),
                'warning' => 'Migration des options comptables des journaux non exécutée. Lancez php artisan migrate.',
            ]);
        }

        $this->ensureDefaultSystemJournals();

        $items = JournalComptable::query()
            ->orderByDesc('is_system')
            ->orderBy('code')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * Recherche un compte comptable par numéro pour vérifier son existence et afficher son intitulé.
     */
    public function lookup(Request $request): JsonResponse
    {
        $numero = trim((string) $request->query('numero', ''));
        $q = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', ''));
        $term = $numero !== '' ? $numero : $q;
        if ($term === '') {
            return response()->json(['success' => true, 'found' => false, 'compte' => null, 'suggestions' => []]);
        }

        if ($type === 'tier' || $type === 'tiers') {
            $suggestions = $this->suggestTierAccounts($term);
            $exact = collect($suggestions)->first(fn ($s) => (string) ($s['numero'] ?? '') === $term);

            return response()->json([
                'success' => true,
                'found' => $exact !== null,
                'compte' => $exact,
                'suggestions' => $suggestions,
            ]);
        }

        $standard = $this->findStandardAccount($numero !== '' ? $numero : $term);
        $tresorerie = $numero !== '' ? $this->findTresorerieAccount($numero) : null;
        $suggestions = $this->suggestAccounts($term);

        if ($standard !== null || $tresorerie !== null) {
            $compte = $standard ?? [
                'numero' => $tresorerie->code_comptable,
                'libelle' => $tresorerie->libelle_comptable,
                'type' => $tresorerie->type_tresorerie,
            ];

            return response()->json([
                'success' => true,
                'found' => true,
                'compte' => $compte,
                'suggestions' => $suggestions,
            ]);
        }

        return response()->json([
            'success' => true,
            'found' => false,
            'compte' => null,
            'suggestions' => $suggestions,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! Schema::hasTable('journal_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des journaux comptables (php artisan migrate).'], 422);
        }

        if (! $this->accountingOptionsReady()) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des options comptables des journaux (php artisan migrate).'], 422);
        }

        $validated = $this->validatePayload($request);

        $item = JournalComptable::create([
            'code' => strtoupper(trim($validated['code'])),
            'libelle' => trim($validated['libelle']),
            'type' => $validated['type'],
            'compte_contrepartie' => $validated['compte_contrepartie'],
            'mode_contrepartie' => $validated['mode_contrepartie'],
            'compte_tresorerie' => $this->nullableString($validated['compte_tresorerie'] ?? null),
            'prefixe_piece' => $this->nullableString($validated['prefixe_piece'] ?? null),
            'prochain_numero' => $validated['prochain_numero'] ?? 1,
            'numerotation' => $validated['numerotation'] ?? 'continue',
            'saisie_analytique' => (bool) ($validated['saisie_analytique'] ?? false),
            'rapprochement' => $validated['rapprochement'],
            'rapprochement_sur' => $validated['rapprochement_sur'],
            'compte_rapprochement' => $validated['compte_rapprochement'],
            'description' => $this->nullableString($validated['description'] ?? null),
            'is_active' => $validated['is_active'] ?? true,
            'is_system' => false,
        ]);

        return response()->json(['success' => true, 'message' => 'Journal comptable créé.', 'data' => $item], 201);
    }

    public function update(Request $request, JournalComptable $journalComptable): JsonResponse
    {
        if (! Schema::hasTable('journal_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des journaux comptables (php artisan migrate).'], 422);
        }

        if (! $this->accountingOptionsReady()) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des options comptables des journaux (php artisan migrate).'], 422);
        }

        $usedDefinitif = DB::table('ecritures_comptables')
            ->where('journal_uuid', $journalComptable->uuid)
            ->whereIn('statut', ['validée', 'validee', 'definitive'])
            ->exists();

        $validated = $this->validatePayload($request, $journalComptable->id);

        $code = strtoupper(trim((string) ($validated['code'] ?? $journalComptable->code)));
        $type = $validated['type'] ?? $journalComptable->type;

        if ($usedDefinitif && ($code !== $journalComptable->code || $type !== $journalComptable->type)) {
            return response()->json(['success' => false, 'message' => 'Journal utilisé par des écritures définitives : code/type non modifiables.'], 422);
        }

        $rapprochementSur = $this->resolveRapprochementTarget($type, (bool) $validated['rapprochement'], $validated['rapprochement_sur']);

        $payload = [
            'code' => $code,
            'libelle' => trim($validated['libelle']),
            'type' => $type,
            'compte_contrepartie' => $validated['compte_contrepartie'],
            'mode_contrepartie' => $validated['mode_contrepartie'],
            'compte_tresorerie' => $this->nullableString($validated['compte_tresorerie'] ?? null),
            'prefixe_piece' => $this->nullableString($validated['prefixe_piece'] ?? null),
            'prochain_numero' => $validated['prochain_numero'] ?? $journalComptable->prochain_numero,
            'numerotation' => $validated['numerotation'] ?? $journalComptable->numerotation ?? 'continue',
            'saisie_analytique' => (bool) ($validated['saisie_analytique'] ?? $journalComptable->saisie_analytique),
            'rapprochement' => (bool) $validated['rapprochement'],
            'rapprochement_sur' => $rapprochementSur,
            'compte_rapprochement' => $this->resolveRapprochementAccount($rapprochementSur, $validated['compte_rapprochement']),
            'description' => $this->nullableString($validated['description'] ?? null),
            'is_active' => $validated['is_active'] ?? $journalComptable->is_active,
        ];

        $journalComptable->update($payload);

        return response()->json(['success' => true, 'message' => 'Journal comptable mis à jour.', 'data' => $journalComptable->fresh()]);
    }

    public function reset(JournalComptable $journalComptable): JsonResponse
    {
        if (! Schema::hasTable('journal_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des journaux comptables (php artisan migrate).'], 422);
        }

        if (! $this->accountingOptionsReady()) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des options comptables des journaux (php artisan migrate).'], 422);
        }

        if (! $journalComptable->is_system) {
            return response()->json(['success' => false, 'message' => 'Seuls les journaux système peuvent être réinitialisés.'], 422);
        }

        $defaults = collect($this->defaultSystemJournals())->firstWhere('code', $journalComptable->code);
        if (! $defaults) {
            return response()->json(['success' => false, 'message' => 'Aucune valeur par défaut trouvée pour ce journal.'], 422);
        }

        $journalComptable->update([
            'libelle' => $defaults['libelle'],
            'type' => $defaults['type'],
            'compte_contrepartie' => $defaults['compte_contrepartie'],
            'mode_contrepartie' => $defaults['mode_contrepartie'],
            'compte_tresorerie' => $defaults['compte_tresorerie'],
            'prefixe_piece' => $defaults['prefixe_piece'],
            'prochain_numero' => $defaults['prochain_numero'],
            'numerotation' => $defaults['numerotation'],
            'saisie_analytique' => (bool) $defaults['saisie_analytique'],
            'rapprochement' => (bool) $defaults['rapprochement'],
            'rapprochement_sur' => $defaults['rapprochement_sur'],
            'compte_rapprochement' => $defaults['compte_rapprochement'],
            'description' => $defaults['description'],
            'is_active' => true,
        ]);

        return response()->json(['success' => true, 'message' => 'Journal réinitialisé aux valeurs par défaut.', 'data' => $journalComptable->fresh()]);
    }

    public function destroy(JournalComptable $journalComptable): JsonResponse
    {
        $used = DB::table('ecritures_comptables')->where('journal_uuid', $journalComptable->uuid)->exists();
        if ($used) {
            return response()->json(['success' => false, 'message' => 'Suppression interdite: journal utilisé par des écritures.'], 422);
        }
        if (! Schema::hasTable('journal_comptables')) {
            return response()->json(['success' => false, 'message' => 'Exécutez d’abord la migration des journaux comptables (php artisan migrate).'], 422);
        }

        if ($journalComptable->is_system) {
            return response()->json(['success' => false, 'message' => 'Les journaux système ne peuvent pas être supprimés.'], 422);
        }

        $journalComptable->delete();

        return response()->json(['success' => true, 'message' => 'Journal comptable supprimé.']);
    }

    private function accountingOptionsReady(): bool
    {
        return Schema::hasTable('journal_comptables')
            && Schema::hasColumn('journal_comptables', 'compte_tresorerie')
            && Schema::hasColumn('journal_comptables', 'mode_contrepartie')
            && Schema::hasColumn('journal_comptables', 'numerotation')
            && Schema::hasColumn('journal_comptables', 'compte_rapprochement')
            && Schema::hasColumn('journal_comptables', 'rapprochement_sur');
    }

    /**
     * @return array<string,mixed>
     */
    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('journal_comptables', 'code')->ignore($ignoreId)],
            'libelle' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'compte_contrepartie' => ['nullable', 'string', 'max:30'],
            'mode_contrepartie' => ['nullable', 'string', Rule::in(self::MODES_CONTREPARTIE)],
            'compte_tresorerie' => ['nullable', 'string', 'max:30'],
            'prefixe_piece' => ['nullable', 'string', 'max:20'],
            'prochain_numero' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'numerotation' => ['nullable', 'string', Rule::in(self::NUMEROTATIONS)],
            'saisie_analytique' => ['nullable', 'boolean'],
            'rapprochement' => ['nullable', 'boolean'],
            'rapprochement_sur' => ['nullable', 'string', Rule::in(self::RAPPROCHEMENT_SUR)],
            'compte_rapprochement' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $type = $validated['type'];
        $modeContrepartie = $this->resolveContrepartieMode($type, $validated['mode_contrepartie'] ?? null);
        $compteContrepartie = $this->resolveContrepartieAccount($modeContrepartie, $validated['compte_contrepartie'] ?? null);
        $compteTresorerie = $this->nullableString($validated['compte_tresorerie'] ?? null);
        $rapprochement = (bool) ($validated['rapprochement'] ?? $this->defaultRapprochementForType($type));
        $rapprochementSur = $this->resolveRapprochementTarget($type, $rapprochement, $validated['rapprochement_sur'] ?? null);
        $compteRapprochement = $this->resolveRapprochementAccount($rapprochementSur, $validated['compte_rapprochement'] ?? null);

        $this->assertAccountExists($compteContrepartie, 'compte_contrepartie');
        $this->assertAccountExists($compteTresorerie, 'compte_tresorerie');
        $this->assertAccountExists($compteRapprochement, 'compte_rapprochement');

        if (in_array($type, ['banque', 'caisse'], true) && $compteTresorerie === null) {
            throw ValidationException::withMessages([
                'compte_tresorerie' => 'Un journal de banque ou de caisse doit avoir un compte de trésorerie.',
            ]);
        }

        if ($rapprochementSur === 'dedie' && $compteRapprochement === null) {
            throw ValidationException::withMessages([
                'compte_rapprochement' => 'Indiquez le compte de rapprochement dédié.',
            ]);
        }

        $validated['mode_contrepartie'] = $modeContrepartie;
        $validated['compte_contrepartie'] = $compteContrepartie;
        $validated['rapprochement'] = $rapprochement;
        $validated['rapprochement_sur'] = $rapprochementSur;
        $validated['compte_rapprochement'] = $compteRapprochement;

        return $validated;
    }

    private function assertAccountExists(?string $numero, string $field): void
    {
        if ($numero === null) {
            return;
        }

        if (! Schema::hasTable('comptes_standards') && ! Schema::hasTable('comptes_comptables_tresorerie')) {
            return;
        }

        $hasAccounts = false;
        if (Schema::hasTable('comptes_standards')) {
            $hasAccounts = CompteStandard::query()->exists();
        }
        if (! $hasAccounts && Schema::hasTable('comptes_comptables_tresorerie')) {
            $hasAccounts = CompteComptableTresorerie::query()->exists();
        }

        // Plan comptable non initialisé : on n'empêche pas la saisie.
        if (! $hasAccounts) {
            return;
        }

        $found = $this->findStandardAccount($numero) !== null || $this->findTresorerieAccount($numero) !== null;

        if (! $found) {
            throw ValidationException::withMessages([
                $field => "Le compte {$numero} n'existe pas dans le plan comptable.",
            ]);
        }
    }

    private function findStandardAccount(string $numero): ?array
    {
        if (! Schema::hasTable('comptes_standards')) {
            return null;
        }

        $compte = CompteStandard::query()
            ->where('numero', $numero)
            ->orderBy('niveau')
            ->first(['numero', 'libelle', 'type']);

        return $compte ? ['numero' => $compte->numero, 'libelle' => $compte->libelle, 'type' => $compte->type] : null;
    }

    private function findTresorerieAccount(string $numero): ?CompteComptableTresorerie
    {
        if (! Schema::hasTable('comptes_comptables_tresorerie')) {
            return null;
        }

        return CompteComptableTresorerie::query()
            ->where('code_comptable', $numero)
            ->first(['code_comptable', 'libelle_comptable', 'type_tresorerie']);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function suggestTierAccounts(string $term): array
    {
        $suggestions = collect();
        $term = trim($term);
        $likePrefix = $term.'%';
        $likeAny = '%'.$term.'%';

        if (Schema::hasTable('clients')) {
            $hasAux = Schema::hasColumn('clients', 'compte_auxiliaire');
            $hasCode = Schema::hasColumn('clients', 'code');
            $q = DB::table('clients')->where(function ($qq) use ($hasAux, $hasCode) {
                if ($hasAux) {
                    $qq->whereNotNull('compte_auxiliaire')->where('compte_auxiliaire', '!=', '');
                }
                if ($hasCode) {
                    $method = $hasAux ? 'orWhere' : 'where';
                    $qq->{$method}(function ($q2) {
                        $q2->whereNotNull('code')->where('code', '!=', '');
                    });
                }
            });
            $q->where(function ($qq) use ($likePrefix, $likeAny, $hasAux, $hasCode) {
                if ($hasAux) {
                    $qq->where('compte_auxiliaire', 'like', $likePrefix);
                }
                if ($hasCode) {
                    $method = $hasAux ? 'orWhere' : 'where';
                    $qq->{$method}('code', 'like', $likePrefix);
                }
                $qq->orWhere('nom', 'like', $likeAny)
                    ->orWhere('raison_sociale', 'like', $likeAny)
                    ->orWhere('code_client', 'like', $likePrefix);
            });
            $cols = array_values(array_filter(['compte_auxiliaire', 'code', 'nom', 'raison_sociale', 'code_client'], fn ($c) => Schema::hasColumn('clients', $c)));
            $suggestions = $suggestions->merge(
                $q->limit(10)->get($cols)
                    ->map(function ($c) {
                        $numero = trim((string) ($c->compte_auxiliaire ?: $c->code ?: ''));

                        return [
                            'numero' => $numero,
                            'libelle' => trim((string) ($c->raison_sociale ?: $c->nom ?: $c->code_client ?: '')),
                            'type' => 'client',
                        ];
                    })
                    ->filter(fn ($c) => $c['numero'] !== '')
            );
        }

        if (Schema::hasTable('fournisseurs')) {
            $hasAux = Schema::hasColumn('fournisseurs', 'compte_auxiliaire');
            $hasCode = Schema::hasColumn('fournisseurs', 'code');
            $q = DB::table('fournisseurs')->where(function ($qq) use ($hasAux, $hasCode) {
                if ($hasAux) {
                    $qq->whereNotNull('compte_auxiliaire')->where('compte_auxiliaire', '!=', '');
                }
                if ($hasCode) {
                    $method = $hasAux ? 'orWhere' : 'where';
                    $qq->{$method}(function ($q2) {
                        $q2->whereNotNull('code')->where('code', '!=', '');
                    });
                }
            });
            $q->where(function ($qq) use ($likePrefix, $likeAny, $hasAux, $hasCode) {
                if ($hasAux) {
                    $qq->where('compte_auxiliaire', 'like', $likePrefix);
                }
                if ($hasCode) {
                    $method = $hasAux ? 'orWhere' : 'where';
                    $qq->{$method}('code', 'like', $likePrefix);
                }
                $qq->orWhere('nom', 'like', $likeAny)
                    ->orWhere('raison_sociale', 'like', $likeAny)
                    ->orWhere('code_fournisseur', 'like', $likePrefix);
            });
            $cols = array_values(array_filter(['compte_auxiliaire', 'code', 'nom', 'raison_sociale', 'code_fournisseur'], fn ($c) => Schema::hasColumn('fournisseurs', $c)));
            $suggestions = $suggestions->merge(
                $q->limit(10)->get($cols)
                    ->map(function ($f) {
                        $numero = trim((string) ($f->compte_auxiliaire ?: $f->code ?: ''));

                        return [
                            'numero' => $numero,
                            'libelle' => trim((string) ($f->raison_sociale ?: $f->nom ?: $f->code_fournisseur ?: '')),
                            'type' => 'fournisseur',
                        ];
                    })
                    ->filter(fn ($f) => $f['numero'] !== '')
            );
        }

        if (Schema::hasTable('autre_tiers')) {
            $hasAux = Schema::hasColumn('autre_tiers', 'compte_auxiliaire');
            $hasCode = Schema::hasColumn('autre_tiers', 'code');
            $q = DB::table('autre_tiers')->where('actif', true)->where(function ($qq) use ($hasAux, $hasCode) {
                if ($hasAux) {
                    $qq->whereNotNull('compte_auxiliaire')->where('compte_auxiliaire', '!=', '');
                }
                if ($hasCode) {
                    $method = $hasAux ? 'orWhere' : 'where';
                    $qq->{$method}(function ($q2) {
                        $q2->whereNotNull('code')->where('code', '!=', '');
                    });
                }
            });
            $q->where(function ($qq) use ($likePrefix, $likeAny, $hasAux, $hasCode) {
                if ($hasAux) {
                    $qq->where('compte_auxiliaire', 'like', $likePrefix);
                }
                if ($hasCode) {
                    $method = $hasAux ? 'orWhere' : 'where';
                    $qq->{$method}('code', 'like', $likePrefix);
                }
                $qq->orWhere('nom', 'like', $likeAny);
            });
            $cols = array_values(array_filter(['compte_auxiliaire', 'code', 'nom'], fn ($c) => Schema::hasColumn('autre_tiers', $c)));
            $suggestions = $suggestions->merge(
                $q->limit(10)->get($cols)
                    ->map(function ($t) {
                        $numero = trim((string) ($t->compte_auxiliaire ?: $t->code ?: ''));

                        return [
                            'numero' => $numero,
                            'libelle' => trim((string) ($t->nom ?: '')),
                            'type' => 'autre_tier',
                        ];
                    })
                    ->filter(fn ($t) => $t['numero'] !== '')
            );
        }

        return $suggestions->unique('numero')->take(15)->values()->all();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function suggestAccounts(string $term): array
    {
        $suggestions = collect();
        $term = trim($term);
        $likePrefix = $term.'%';
        $likeAny = '%'.$term.'%';

        if (Schema::hasTable('comptes_standards')) {
            $suggestions = $suggestions->merge(
                CompteStandard::query()
                    ->where(function ($q) use ($likePrefix, $likeAny) {
                        $q->where('numero', 'like', $likePrefix)->orWhere('libelle', 'like', $likeAny);
                    })
                    ->orderBy('numero')
                    ->limit(10)
                    ->get(['numero', 'libelle', 'type'])
                    ->map(fn (CompteStandard $c) => ['numero' => $c->numero, 'libelle' => $c->libelle, 'type' => $c->type])
            );
        }

        if (Schema::hasTable('comptes_comptables_tresorerie')) {
            $suggestions = $suggestions->merge(
                CompteComptableTresorerie::query()
                    ->where(function ($q) use ($likePrefix, $likeAny) {
                        $q->where('code_comptable', 'like', $likePrefix)->orWhere('libelle_comptable', 'like', $likeAny);
                    })
                    ->orderBy('code_comptable')
                    ->limit(10)
                    ->get(['code_comptable', 'libelle_comptable', 'type_tresorerie'])
                    ->map(fn (CompteComptableTresorerie $c) => [
                        'numero' => $c->code_comptable,
                        'libelle' => $c->libelle_comptable,
                        'type' => $c->type_tresorerie,
                    ])
            );
        }

        return $suggestions->unique('numero')->sortBy('numero')->take(10)->values()->all();
    }

    private function resolveContrepartieMode(string $type, mixed $value): string
    {
        $mode = $this->nullableString($value) ?? $this->defaultModeForType($type);

        return in_array($mode, self::MODES_CONTREPARTIE, true) ? $mode : $this->defaultModeForType($type);
    }

    private function resolveContrepartieAccount(string $mode, mixed $value): ?string
    {
        if ($mode === 'aucune') {
            return null;
        }

        return $this->nullableString($value);
    }

    private function defaultModeForType(string $type): string
    {
        return in_array($type, ['general', 'operations_diverses', 'a_nouveaux'], true) ? 'centralisee' : 'detaillee';
    }

    private function defaultRapprochementForType(string $type): bool
    {
        return in_array($type, ['banque', 'caisse'], true);
    }

    private function nullableString(mixed $value): ?string
    {
        $v = is_string($value) ? trim($value) : $value;
        if ($v === '' || $v === null) {
            return null;
        }

        return (string) $v;
    }

    private function resolveRapprochementTarget(string $type, bool $enabled, mixed $value): ?string
    {
        if (! $enabled || ! in_array($type, ['banque', 'caisse'], true)) {
            return null;
        }

        $target = $this->nullableString($value) ?? 'tresorerie';

        return in_array($target, self::RAPPROCHEMENT_SUR, true) ? $target : 'tresorerie';
    }

    private function resolveRapprochementAccount(?string $target, mixed $value): ?string
    {
        if ($target !== 'dedie') {
            return null;
        }

        return $this->nullableString($value);
    }

    private function ensureDefaultSystemJournals(): void
    {
        if (! Schema::hasTable('journal_comptables')) {
            return;
        }

        foreach ($this->defaultSystemJournals() as $row) {
            $exists = JournalComptable::query()->where('code', $row['code'])->exists();
            if ($exists) {
                continue;
            }

            JournalComptable::query()->create([
                'code' => $row['code'],
                'libelle' => $row['libelle'],
                'type' => $row['type'],
                'compte_contrepartie' => $row['compte_contrepartie'],
                'mode_contrepartie' => $row['mode_contrepartie'],
                'compte_tresorerie' => $row['compte_tresorerie'],
                'prefixe_piece' => $row['prefixe_piece'],
                'prochain_numero' => $row['prochain_numero'],
                'numerotation' => $row['numerotation'],
                'saisie_analytique' => $row['saisie_analytique'],
                'rapprochement' => $row['rapprochement'],
                'rapprochement_sur' => $row['rapprochement_sur'],
                'compte_rapprochement' => $row['compte_rapprochement'],
                'description' => $row['description'],
                'is_system' => true,
                'is_active' => true,
            ]);
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function defaultSystemJournals(): array
    {
        return [
            $this->defaultJournal(1, 'ACH', 'Journal des achats', 'achats', 'ACH', 'Achats fournisseurs et charges liées.'),
            $this->defaultJournal(2, 'VTE', 'Journal des ventes', 'ventes', 'VTE', 'Ventes clients et produits.'),
            $this->defaultJournal(3, 'BQ', 'Journal de banque', 'banque', 'BQ', 'Encaissements et décaissements bancaires.', rapprochement: true),
            $this->defaultJournal(4, 'CAI', 'Journal de caisse', 'caisse', 'CAI', 'Mouvements de caisse.', rapprochement: true),
            $this->defaultJournal(5, 'OD', 'Journal des opérations diverses', 'operations_diverses', 'OD', 'Écritures diverses et régularisations.', numerotation: 'annuelle'),
            $this->defaultJournal(6, 'AN', 'Journal des à-nouveaux', 'a_nouveaux', 'AN', "Reprise des soldes à l'ouverture.", numerotation: 'annuelle'),
            $this->defaultJournal(7, 'PAI', 'Journal de paie', 'paie', 'PAI', 'Salaires et charges sociales.'),
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function defaultJournal(
        int $id,
        string $code,
        string $libelle,
        string $type,
        string $prefixe,
        string $description,
        bool $rapprochement = false,
        string $numerotation = 'continue',
    ): array {
        return [
            'id' => $id,
            'uuid' => null,
            'code' => $code,
            'libelle' => $libelle,
            'type' => $type,
            'compte_contrepartie' => null,
            'mode_contrepartie' => $this->defaultModeForType($type),
            'compte_tresorerie' => null,
            'prefixe_piece' => $prefixe,
            'prochain_numero' => 1,
            'numerotation' => $numerotation,
            'saisie_analytique' => false,
            'rapprochement' => $rapprochement,
            'rapprochement_sur' => $rapprochement ? 'tresorerie' : null,
            'compte_rapprochement' => null,
            'description' => $description,
            'is_system' => true,
            'is_active' => true,
        ];
    }
}
