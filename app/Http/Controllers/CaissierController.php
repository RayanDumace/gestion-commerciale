<?php

namespace App\Http\Controllers;

use App\Http\Requests\CaissierRequest;
use App\Models\Agence;
use App\Models\Caissier;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CaissierController extends Controller
{
    /**
     * Afficher la liste des caissiers
     */
    public function index(Request $request): JsonResponse|\Illuminate\View\View
    {
        if ($request->filled('agence_uuid') && ! $request->filled('agence_id')) {
            $request->merge(['agence_id' => UuidForeignKeyResolver::value($request, 'agence', 'agences')]);
        }
        $query = Caissier::with(['agence', 'caisses.agence'])
            ->filterByAgency(); // Filtre automatique par agence selon le rôle

        // Exclure les caissiers des agences en construction
        $validAgencyIds = Agence::getValidAgencyIds();
        if (! empty($validAgencyIds)) {
            $query->whereIn('agence_uuid', UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            // Si aucune agence valide, ne rien retourner
            $query->whereRaw('1 = 0');
        }

        $statistiquesQuery = (clone $query);

        // Filtres
        if ($request->filled('recherche')) {
            $recherche = $request->string('recherche')->trim()->toString();
            $query->where(function ($q) use ($recherche) {
                $q->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('prenom', 'like', "%{$recherche}%")
                    ->orWhere('email', 'like', "%{$recherche}%")
                    ->orWhere('matricule', 'like', "%{$recherche}%");
            });
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->string('statut')->toString());
        }

        // Si l'utilisateur est superviseur/super admin, permettre un filtre manuel par agence
        $user = \Illuminate\Support\Facades\Auth::user();
        $agenceId = $request->input('agence_id');
        if (UuidForeignKeyResolver::isUuid($agenceId)) {
            $agenceId = UuidForeignKeyResolver::idForUuid('agences', $agenceId);
        }
        $agenceUuid = UuidForeignKeyResolver::uuidForId('agences', $agenceId);
        if ($user && $user->canViewAllAgencies() && $agenceUuid) {
            // Vérifier que l'agence n'est pas en construction (si l'option n'est pas activée)
            if (in_array((int) $agenceId, array_map('intval', $validAgencyIds), true)) {
                $query->where('agence_uuid', $agenceUuid);
            }
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }

        $query->orderBy('created_at', 'desc');

        // La vue redesignée demande explicitement une pagination serveur.
        // Les anciens appelants (sans `page` / `per_page`) conservent la liste plate.
        if ($request->filled('page') || $request->filled('per_page')) {
            $parPage = min(max($request->integer('per_page', 10), 1), 50);
            $paginator = $query->paginate($parPage)->withQueryString();
            $paginator->setCollection(
                $paginator->getCollection()->map(fn (Caissier $caissier): array => $this->formaterCaissier($caissier)),
            );

            return response()->json(array_merge($paginator->toArray(), [
                'statistiques' => $this->calculerStatistiques($statistiquesQuery),
            ]));
        }

        $caissiers = $query->get()->map(fn (Caissier $caissier): array => $this->formaterCaissier($caissier));

        if ($request->wantsJson()) {
            return response()->json($caissiers);
        }

        return view('caissiers.index', compact('caissiers'));
    }

    /**
     * Créer un nouveau caissier
     */
    public function store(CaissierRequest $request)
    {
        try {
            $data = $request->validated();
            [$caisseIds, $principaleId] = $this->extraireCaisses($data);
            $caissier = Caissier::create($data);
            $this->syncCaisses($caissier, $caisseIds, $principaleId);

            return response()->json([
                'success' => true,
                'message' => 'Caissier créé avec succès!',
                'caissier' => $caissier->load(['agence', 'caisses.agence']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du caissier: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher les détails d'un caissier
     */
    public function show(mixed $id)
    {
        try {
            $caissier = Caissier::with(['agence', 'caisses.agence'])->findOrFail($this->resolveCaissierKey($id));

            $data = $this->formaterCaissier($caissier);
            $data['created_at'] = $caissier->created_at?->format('d/m/Y H:i');
            $data['updated_at'] = $caissier->updated_at?->format('d/m/Y H:i');

            if (request()->wantsJson()) {
                return response()->json($data);
            }

            return view('caissiers.show', compact('caissier'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Caissier non trouvé',
            ], 404);
        }
    }

    /**
     * Mettre à jour un caissier
     */
    public function update(CaissierRequest $request, mixed $id)
    {
        try {
            $caissier = Caissier::findOrFail($this->resolveCaissierKey($id));
            $data = $request->validated();
            [$caisseIds, $principaleId] = $this->extraireCaisses($data);
            $caissier->update($data);
            $this->syncCaisses($caissier, $caisseIds, $principaleId);

            return response()->json([
                'success' => true,
                'message' => 'Caissier modifié avec succès!',
                'caissier' => $this->formaterCaissier($caissier->load(['agence', 'caisses.agence'])),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du caissier: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer un caissier
     */
    public function destroy(mixed $id)
    {
        try {
            $caissier = Caissier::findOrFail($this->resolveCaissierKey($id));
            $caissier->delete();

            return response()->json([
                'success' => true,
                'message' => 'Caissier supprimé avec succès!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du caissier: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Suspendre/Activer un caissier
     */
    public function suspendre(mixed $id)
    {
        try {
            $caissier = Caissier::findOrFail($this->resolveCaissierKey($id));

            // Alterner entre suspendu et actif
            $nouveauStatut = $caissier->statut === 'suspendu' ? 'actif' : 'suspendu';
            $caissier->update(['statut' => $nouveauStatut]);

            return response()->json([
                'success' => true,
                'message' => $nouveauStatut === 'suspendu'
                    ? 'Caissier suspendu avec succès!'
                    : 'Caissier réactivé avec succès!',
                'caissier' => $caissier,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du statut: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les statistiques des caissiers
     */
    public function statistiques(): JsonResponse
    {
        try {
            $query = $this->requeteStatistiques();

            return response()->json($this->calculerStatistiques($query));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des statistiques',
            ], 500);
        }
    }

    private function resolveCaissierKey(mixed $identifier): mixed
    {
        if (! UuidForeignKeyResolver::isUuid($identifier)) {
            return $identifier;
        }

        $caissier = UuidForeignKeyResolver::findModel(Caissier::class, $identifier);
        if ($caissier === null) {
            abort(404, 'Caissier introuvable');
        }

        return $caissier->getKey();
    }

    /**
     * Requête de base partagée entre la liste et les statistiques.
     */
    private function requeteStatistiques(): Builder
    {
        $query = Caissier::query();
        $validAgencyIds = Agence::getValidAgencyIds();

        if (! empty($validAgencyIds)) {
            $query->whereIn('agence_uuid', UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds));
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /**
     * @return array<string, int>
     */
    private function calculerStatistiques(Builder $query): array
    {
        return [
            'total_caissiers' => (clone $query)->count(),
            'caissiers_actifs' => (clone $query)->where('statut', 'actif')->count(),
            'caissiers_suspendus' => (clone $query)->where('statut', 'suspendu')->count(),
            'superviseurs' => (clone $query)->where('role', 'superviseur')->count(),
            'chefs_caisse' => (clone $query)->where('role', 'chef_caisse')->count(),
            'ordonnateurs' => 0,
            'caisses_associees' => (clone $query)->distinct()->count(
                UuidForeignKeyResolver::selectColumns('caissiers', ['agence_uuid', 'agence_id'])[0]
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formaterCaissier(Caissier $caissier): array
    {
        $caisses = $caissier->relationLoaded('caisses')
            ? $caissier->caisses->map(fn ($caisse) => [
                'id' => $caisse->id,
                'uuid' => UuidForeignKeyResolver::routeIdentifier($caisse),
                'nom' => $caisse->nom_caisse,
                'nom_caisse' => $caisse->nom_caisse,
                'agence_id' => $caisse->agence_id,
                'agence_uuid' => $caisse->agence_uuid ?? UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id),
                'agence' => $caisse->agence?->libelle ?? 'N/A',
                'is_principale' => (bool) ($caisse->pivot?->is_principale),
            ])->values()
            : collect();

        $principale = $caisses->firstWhere('is_principale', true);

        return [
            'id' => $caissier->id,
            'uuid' => UuidForeignKeyResolver::routeIdentifier($caissier),
            'nom' => $caissier->nom,
            'prenom' => $caissier->prenom,
            'nom_complet' => $caissier->nom_complet,
            'initials' => $caissier->initials,
            'email' => $caissier->email,
            'telephone' => $caissier->telephone,
            'matricule' => $caissier->matricule,
            'agence_id' => $caissier->agence_id,
            'agence_uuid' => $caissier->agence_uuid ?? UuidForeignKeyResolver::uuidForId('agences', $caissier->agence_id),
            'agence' => $caissier->agence ? $caissier->agence->libelle : 'N/A',
            'statut' => $caissier->statut,
            'role' => $caissier->role,
            'limite' => number_format((float) $caissier->limite_journaliere, 0, ',', ' ').' FCFA',
            'limite_journaliere' => $caissier->limite_journaliere,
            'date_affectation' => $caissier->date_affectation?->format('Y-m-d') ?? '',
            'date_affectation_formatee' => $caissier->date_affectation?->format('d/m/Y') ?? '',
            'notes' => $caissier->notes,
            'caisses' => $caisses->all(),
            'caisse_ids' => $caisses->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'caisse_uuids' => $caisses->pluck('uuid')->filter()->values()->all(),
            'caisse_principale_id' => $principale['id'] ?? null,
            'caisse_principale_uuid' => $principale['uuid'] ?? null,
            'caisse_principale' => $principale['nom'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<int, int>, 1: int|null}
     */
    private function extraireCaisses(array &$data): array
    {
        $caisseIds = UuidForeignKeyResolver::ids('caisses', array_merge(
            (array) ($data['caisse_ids'] ?? []),
            (array) ($data['caisse_uuids'] ?? [])
        ));

        $principaleIdentifier = $data['caisse_principale_id'] ?? $data['caisse_principale_uuid'] ?? null;
        $principaleId = $principaleIdentifier !== null && $principaleIdentifier !== ''
            ? UuidForeignKeyResolver::idForUuid('caisses', $principaleIdentifier)
            : null;

        unset($data['caisse_ids'], $data['caisse_uuids'], $data['caisse_principale_id'], $data['caisse_principale_uuid']);

        if ($principaleId !== null && ! in_array($principaleId, $caisseIds, true)) {
            $principaleId = null;
        }

        if ($principaleId === null && count($caisseIds) === 1) {
            $principaleId = $caisseIds[0];
        }

        return [$caisseIds, $principaleId];
    }

    /**
     * @param  array<int, int>  $caisseIds
     */
    private function syncCaisses(Caissier $caissier, array $caisseIds, ?int $principaleId): void
    {
        $sync = [];
        foreach ($caisseIds as $caisseId) {
            $sync[UuidForeignKeyResolver::pivotValue('caissier_caisse', 'caisse_uuid', 'caisses', $caisseId)] = UuidForeignKeyResolver::pivotAttributes('caissier_caisse', [
                'caissier_id' => $caissier->id,
                'caissier_uuid' => UuidForeignKeyResolver::routeIdentifier($caissier),
                'caisse_id' => $caisseId,
                'caisse_uuid' => UuidForeignKeyResolver::uuidForId('caisses', $caisseId),
                'is_principale' => $principaleId !== null && (int) $caisseId === (int) $principaleId,
            ]);
        }

        $caissier->caisses()->sync($sync);

        $caissierUuid = UuidForeignKeyResolver::routeIdentifier($caissier);
        $ancienneCaisseIds = \App\Models\Caisse::where('caissier_uuid', $caissierUuid)->pluck('id')->all();
        foreach ($ancienneCaisseIds as $ancienneCaisseId) {
            if (! in_array((int) $ancienneCaisseId, array_map('intval', $caisseIds), true)) {
                \App\Models\Caisse::whereKey($ancienneCaisseId)
                    ->update(array_filter([
                        'caissier_id' => null,
                        'caissier_uuid' => null,
                    ], fn (mixed $value, string $column): bool => Schema::hasColumn('caisses', $column), ARRAY_FILTER_USE_BOTH));
            }
        }

        if ($principaleId !== null) {
            \App\Models\Caisse::whereKey($principaleId)
                ->update(UuidForeignKeyResolver::pivotAttributes('caisses', [
                    'caissier_id' => $caissier->id,
                    'caissier_uuid' => $caissierUuid,
                ]));
        }
    }

    /**
     * Obtenir la liste des agences pour les sélecteurs
     * Récupère uniquement les agences dont le type_agence est 'agence'
     */
    public function agences(Request $request)
    {
        try {
            // Exclure les agences en construction selon les paramètres société
            $query = Agence::query()->excludeConstruction();

            // Filtres
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('identifiant', 'like', "%{$search}%")
                        ->orWhere('libelle', 'like', "%{$search}%")
                        ->orWhere('ville', 'like', "%{$search}%")
                        ->orWhere('responsable', 'like', "%{$search}%");
                });
            }

            if ($request->filled('type')) {
                $query->where('type_agence', $request->type);
            } elseif ($request->get('tous_types') == '1') {
                // Si tous_types=1 : charger tous les types sans filtre
            } else {
                // Par défaut : seulement les agences
                $query->where('type_agence', 'agence');
            }

            if ($request->filled('statut')) {
                // Vérifier si l'option est activée dans les paramètres société
                $parametreSociete = \App\Models\ParametreSociete::first();
                $afficherAgencesConstruction = $parametreSociete && $parametreSociete->afficher_agences_construction;

                // Si l'option n'est pas activée et que l'utilisateur essaie de filtrer par "en_construction", ignorer ce filtre
                if ($afficherAgencesConstruction || $request->statut !== 'en_construction') {
                    $query->where('statut', $request->statut);
                }
            }

            if ($request->filled('region')) {
                $query->where(function ($q) use ($request) {
                    $q->where('region', 'like', "%{$request->region}%")
                        ->orWhere('ville', 'like', "%{$request->region}%");
                });
            }

            if ($request->filled('ville')) {
                $query->where('ville', 'like', "%{$request->ville}%");
            }

            $agences = $query->get();

            // Enrichir chaque agence avec l'ID de la ville et ajouter l'alias 'nom'
            $agences = $agences->map(function ($agence) {
                // Récupérer l'ID de la ville depuis le nom de la ville
                if ($agence->ville) {
                    $ville = \App\Models\Ville::where('nom', $agence->ville)->first();
                    $agence->ville_id = $ville ? $ville->id : null;
                } else {
                    $agence->ville_id = null;
                }

                // Ajouter l'alias 'nom' pour le frontend
                $agence->nom = $agence->libelle;

                return $agence;
            });

            return response()->json($agences);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des agences',
            ], 500);
        }
    }
}
