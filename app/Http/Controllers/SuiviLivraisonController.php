<?php

namespace App\Http\Controllers;

use App\Models\Livraison;
use App\Models\LivraisonPoint;
use App\Models\LivraisonPosition;
use App\Models\Transporteur;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SuiviLivraisonController extends Controller
{
    /**
     * Livraisons visibles par le livreur connecté (ou toutes pour un superviseur).
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Livraison::query()
                ->with(['bordereau', 'client', 'transporteur', 'points', 'tournee'])
                ->whereNotNull('transporteur_uuid');

            $this->appliquerPorteeLivreur($query, $request->user());
            $this->appliquerFiltres($query, $request);

            $query->orderByRaw("CASE statut WHEN 'assignee' THEN 1 WHEN 'en_cours' THEN 2 WHEN 'en_preparation' THEN 3 WHEN 'terminee' THEN 4 WHEN 'annulee' THEN 5 ELSE 6 END")
                ->orderByDesc('created_at');

            $formater = fn (Livraison $livraison): array => $this->formaterLivraison($livraison);

            if ($request->boolean('paginate')) {
                $parPage = (int) $request->integer('per_page', 10);
                $parPage = $parPage > 0 ? min($parPage, 100) : 10;

                $paginateur = $query->paginate($parPage);
                $paginateur->through($formater);

                return response()->json($paginateur);
            }

            return response()->json($query->get()->map($formater)->values());
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des livraisons: '.$e->getMessage()], 500);
        }
    }

    /**
     * Livraisons regroupées en livraisons directes et tournées.
     */
    public function groupes(Request $request): JsonResponse
    {
        try {
            $query = Livraison::query()
                ->with(['bordereau', 'client', 'transporteur', 'points', 'tournee.transporteur'])
                ->whereNotNull('transporteur_uuid');

            $this->appliquerPorteeLivreur($query, $request->user());
            $this->appliquerFiltres($query, $request);

            $query->orderByRaw("CASE statut WHEN 'assignee' THEN 1 WHEN 'en_cours' THEN 2 WHEN 'en_preparation' THEN 3 WHEN 'terminee' THEN 4 WHEN 'annulee' THEN 5 ELSE 6 END")
                ->orderByDesc('created_at');

            $livraisons = $query->get();

            $directes = $livraisons
                ->whereNull('tournee_id')
                ->map(fn (Livraison $livraison): array => $this->formaterLivraison($livraison))
                ->values();

            $tournees = $livraisons
                ->whereNotNull('tournee_id')
                ->groupBy('tournee_id')
                ->map(function ($groupe): array {
                    /** @var Livraison $premiere */
                    $premiere = $groupe->first();
                    $tournee = $premiere->tournee;
                    $arrets = $groupe->sortBy('ordre_tournee')->values();
                    $arretsTermines = $arrets
                        ->filter(fn (Livraison $livraison): bool => in_array($livraison->statut, ['terminee', 'partielle', 'echec', 'annulee'], true))
                        ->count();
                    $nombreArrets = $arrets->count();

                    return [
                        'id' => $tournee?->id,
                        'code_tournee' => $tournee?->code_tournee,
                        'date_tournee' => optional($tournee?->date_tournee)->format('d/m/Y'),
                        'statut' => $tournee?->statut,
                        'transporteur' => $tournee?->transporteur?->nom ?? $premiere->transporteur?->nom,
                        'geolocalisation' => (bool) $tournee?->geolocalisation,
                        'nombre_arrets' => $nombreArrets,
                        'arrets_termines' => $arretsTermines,
                        'progression' => $nombreArrets > 0 ? (int) round(($arretsTermines / $nombreArrets) * 100) : 0,
                        'livraisons' => $arrets
                            ->map(fn (Livraison $livraison): array => $this->formaterLivraison($livraison))
                            ->values(),
                    ];
                })
                ->values();

            return response()->json([
                'directes' => $directes,
                'tournees' => $tournees,
                'total_directes' => $directes->count(),
                'total_tournees' => $tournees->count(),
                'total_livraisons' => $livraisons->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des livraisons: '.$e->getMessage()], 500);
        }
    }

    /**
     * Statistiques du module de suivi.
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            $query = Livraison::query()->whereNotNull('transporteur_uuid');
            $this->appliquerPorteeLivreur($query, $request->user());

            $lignes = $query
                ->selectRaw('COUNT(*) as total_livraisons')
                ->selectRaw("SUM(CASE WHEN statut = 'assignee' THEN 1 ELSE 0 END) as livraisons_assignees")
                ->selectRaw("SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as livraisons_en_cours")
                ->selectRaw("SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as livraisons_terminees")
                ->selectRaw("SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as livraisons_annulees")
                ->first();

            return response()->json([
                'total_livraisons' => (int) ($lignes->total_livraisons ?? 0),
                'livraisons_assignees' => (int) ($lignes->livraisons_assignees ?? 0),
                'livraisons_en_cours' => (int) ($lignes->livraisons_en_cours ?? 0),
                'livraisons_terminees' => (int) ($lignes->livraisons_terminees ?? 0),
                'livraisons_annulees' => (int) ($lignes->livraisons_annulees ?? 0),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du calcul des statistiques: '.$e->getMessage()], 500);
        }
    }

    /**
     * Détail complet d'une livraison suivie.
     */
    public function show(Request $request, Livraison $livraison): JsonResponse
    {
        if (! $this->peutAcceder($request->user(), $livraison)) {
            return response()->json(['error' => 'Vous n\'avez pas accès à cette livraison'], 403);
        }

        $livraison->load([
            'bordereau',
            'client',
            'transporteur.user',
            'tournee.transporteur',
            'articles.article',
            'points.articles.article',
            'points.valideur',
            'positions.user',
        ]);

        return response()->json($this->formaterLivraison($livraison, true));
    }

    /**
     * Démarrer une livraison affectée (déduit le stock).
     */
    public function demarrer(Request $request, Livraison $livraison): JsonResponse
    {
        if (! $this->peutAcceder($request->user(), $livraison)) {
            return response()->json(['error' => 'Vous n\'avez pas accès à cette livraison'], 403);
        }

        if (! in_array($livraison->statut, ['assignee', 'en_preparation'], true)) {
            return response()->json(['error' => 'Cette livraison ne peut pas être démarrée'], 400);
        }

        if ($livraison->points()->count() === 0) {
            return response()->json([
                'error' => 'Aucun point d\'étape configuré pour cette livraison.',
                'code' => 'points_missing',
            ], 422);
        }

        if ($erreur = $this->verifierPosition($request, $livraison, 'demarrage')) {
            return $erreur;
        }

        return app(LivraisonController::class)->commencer($request, $livraison);
    }

    /**
     * Valider un point d'étape avec rapport de livraison.
     */
    public function validerPoint(Request $request, Livraison $livraison, LivraisonPoint $point): JsonResponse
    {
        if ((int) $point->livraison_id !== (int) $livraison->id) {
            return response()->json(['error' => 'Ce point n\'appartient pas à cette livraison'], 404);
        }

        if (! $this->peutAcceder($request->user(), $livraison)) {
            return response()->json(['error' => 'Vous n\'avez pas accès à cette livraison'], 403);
        }

        if ($livraison->statut !== 'en_cours') {
            return response()->json(['error' => 'La livraison doit être en cours pour valider un point'], 400);
        }

        if ($point->estValide()) {
            return response()->json(['error' => 'Ce point a déjà été validé'], 400);
        }

        $validator = Validator::make($request->all(), [
            'rapport' => 'required|string|max:2000',
            'receptionnaire' => 'nullable|string|max:255',
            'articles' => 'nullable|array',
            'articles.*.id' => 'required|integer',
            'articles.*.quantite_livree' => 'required|integer|min:0',
            'articles.*.remarques' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Erreur de validation', 'details' => $validator->errors()], 422);
        }

        if ($erreur = $this->verifierPosition($request, $livraison, 'validation_point', $point)) {
            return $erreur;
        }

        $data = $validator->validated();

        try {
            DB::beginTransaction();

            $point->load('articles');
            $livrees = collect($data['articles'] ?? [])->keyBy('id');
            $totalQuantite = 0;
            $totalLivree = 0;

            foreach ($point->articles as $allocation) {
                $ligneLivree = $livrees->get($allocation->id);
                $quantiteLivree = $ligneLivree
                    ? (int) $ligneLivree['quantite_livree']
                    : (int) $allocation->quantite;

                $allocation->update([
                    'quantite_livree' => $quantiteLivree,
                    'remarques' => $ligneLivree['remarques'] ?? $allocation->remarques,
                ]);

                $totalQuantite += (int) $allocation->quantite;
                $totalLivree += $quantiteLivree;
            }

            $statutPoint = $totalLivree >= $totalQuantite
                ? LivraisonPoint::STATUT_LIVRE
                : LivraisonPoint::STATUT_PARTIEL;

            $point->update([
                'statut' => $statutPoint,
                'rapport' => $data['rapport'],
                'receptionnaire' => $data['receptionnaire'] ?? null,
                'latitude' => $request->input('latitude'),
                'longitude' => $request->input('longitude'),
                'precision_metres' => $request->input('precision_metres'),
                'date_validation' => now(),
                'valide_par' => $request->user()->id,
                'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()->id),
            ]);

            DB::commit();

            $point->refresh()->load('articles.article', 'valideur');
            $livraison->refresh()->load('points');

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: $request->user(),
                model: $livraison,
                description: "Point de livraison validé ({$point->libelle})",
                properties: [
                    'livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id),
                    'point_id' => $point->id,
                    'statut_point' => $point->statut,
                ]
            );

            return response()->json([
                'message' => 'Point de livraison validé avec succès',
                'point' => $point,
                'progression' => $livraison->progression,
                'points_restants' => $livraison->points->filter(fn (LivraisonPoint $p): bool => ! $p->estValide())->count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Erreur lors de la validation du point: '.$e->getMessage()], 500);
        }
    }

    /**
     * Terminer la livraison après validation de tous les points.
     */
    public function terminer(Request $request, Livraison $livraison): JsonResponse
    {
        if (! $this->peutAcceder($request->user(), $livraison)) {
            return response()->json(['error' => 'Vous n\'avez pas accès à cette livraison'], 403);
        }

        if ($livraison->statut !== 'en_cours') {
            return response()->json(['error' => 'Seules les livraisons en cours peuvent être terminées'], 400);
        }

        $livraison->load('points');

        $pointsNonValides = $livraison->points->filter(fn (LivraisonPoint $point): bool => ! $point->estValide());

        if ($pointsNonValides->isNotEmpty()) {
            return response()->json([
                'error' => 'Tous les points d\'étape doivent être validés avant de terminer la livraison.',
                'code' => 'points_incomplete',
                'points_restants' => $pointsNonValides->map(fn (LivraisonPoint $point): array => [
                    'id' => $point->id,
                    'ordre' => $point->ordre,
                    'libelle' => $point->libelle,
                ])->values(),
            ], 422);
        }

        if ($erreur = $this->verifierPosition($request, $livraison, 'terminaison')) {
            return $erreur;
        }

        return app(LivraisonController::class)->terminer($request, $livraison);
    }

    /**
     * Valider une livraison directe avec son rapport de livraison.
     */
    public function validerLivraison(Request $request, Livraison $livraison): JsonResponse
    {
        if (! $this->peutAcceder($request->user(), $livraison)) {
            return response()->json(['error' => 'Vous n\'avez pas accès à cette livraison'], 403);
        }

        if ($livraison->tournee_id !== null) {
            return response()->json(['error' => 'Cet arrêt doit être validé depuis sa tournée.'], 400);
        }

        if ($livraison->statut !== 'en_cours') {
            return response()->json(['error' => 'La livraison doit être en cours pour être validée'], 400);
        }

        $validator = Validator::make($request->all(), [
            'rapport' => 'required|string|max:2000',
            'receptionnaire' => 'nullable|string|max:255',
            'resultat' => 'nullable|in:livre,partiel,echec',
            'articles' => 'nullable|array',
            'articles.*.id' => 'required_with:articles|integer',
            'articles.*.quantite_livree' => 'required_with:articles|numeric|min:0',
            'articles.*.remarques' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Erreur de validation', 'details' => $validator->errors()], 422);
        }

        if ($erreur = $this->verifierPosition($request, $livraison, 'validation_livraison')) {
            return $erreur;
        }

        $data = $validator->validated();
        $resultat = $data['resultat'] ?? 'livre';

        try {
            DB::beginTransaction();

            $livraison->load('articles.article', 'bordereau.articles', 'points');

            if ($resultat === 'echec') {
                $response = app(LivraisonController::class)->annuler(
                    new Request(['motif' => $data['rapport']]),
                    $livraison
                );

                if ($response->getStatusCode() >= 400) {
                    $message = $response->getData(true)['error'] ?? 'Erreur lors de l\'annulation de la livraison.';

                    throw new \RuntimeException($message);
                }

                $livraison->refresh()->update([
                    'statut' => 'echec',
                    'rapport_livraison' => $data['rapport'],
                    'receptionnaire' => $data['receptionnaire'] ?? null,
                    'date_effective' => now(),
                    'termine_par' => $request->user()->id,
                    'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()->id),
                ]);
            } else {
                $quantites = collect($data['articles'] ?? [])->keyBy('id');
                $totalPrevu = 0;
                $totalLivre = 0;

                foreach ($livraison->articles as $ligne) {
                    $quantiteLivree = $resultat === 'partiel' && $quantites->has($ligne->id)
                        ? max(0, min((int) $ligne->quantite, (int) $quantites->get($ligne->id)['quantite_livree']))
                        : (int) $ligne->quantite;

                    $ligne->update([
                        'quantite_livree' => $quantiteLivree,
                        'statut' => $quantiteLivree > 0 ? 'livre' : 'annule',
                    ]);

                    $totalPrevu += (int) $ligne->quantite;
                    $totalLivre += $quantiteLivree;
                }

                $resultatFinal = $resultat === 'livre' && $totalLivre >= $totalPrevu ? 'terminee' : 'partielle';
                $statutPoint = $totalLivre >= $totalPrevu
                    ? LivraisonPoint::STATUT_LIVRE
                    : LivraisonPoint::STATUT_PARTIEL;

                $livraison->update([
                    'statut' => $resultatFinal,
                    'rapport_livraison' => $data['rapport'],
                    'receptionnaire' => $data['receptionnaire'] ?? null,
                    'geolocalisation' => $livraison->geolocalisation || $request->filled('latitude'),
                    'date_effective' => now(),
                    'heure_effective' => now(),
                    'termine_par' => $request->user()->id,
                    'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()->id),
                ]);

                foreach ($livraison->points as $point) {
                    if ($point->estValide()) {
                        continue;
                    }

                    $point->update([
                        'statut' => $statutPoint,
                        'rapport' => $data['rapport'],
                        'receptionnaire' => $data['receptionnaire'] ?? null,
                        'latitude' => $request->input('latitude'),
                        'longitude' => $request->input('longitude'),
                        'precision_metres' => $request->input('precision_metres'),
                        'date_validation' => now(),
                        'valide_par' => $request->user()->id,
                        'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()->id),
                    ]);
                }

                $livraison->bordereau?->update([
                    'statut' => $resultatFinal === 'terminee' ? 'livre' : 'partiel',
                ]);
            }

            DB::commit();

            $livraison->refresh()->load('articles.article', 'points.articles.article', 'points.valideur', 'tournee');

            \App\Models\ActivityLog::log(
                action: 'updated',
                user: $request->user(),
                model: $livraison,
                description: "Livraison validée ({$livraison->code_livraison}) - {$livraison->statut}",
                properties: [
                    'code_livraison' => $livraison->code_livraison,
                    'statut' => $livraison->statut,
                    'resultat' => $resultat,
                ]
            );

            return response()->json([
                'message' => 'Livraison validée avec succès.',
                'livraison' => $this->formaterLivraison($livraison, true),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['error' => 'Erreur lors de la validation de la livraison: '.$e->getMessage()], 500);
        }
    }

    /**
     * Contrôle du GPS et journalisation de la position.
     */
    private function verifierPosition(Request $request, Livraison $livraison, string $action, ?LivraisonPoint $point = null): ?JsonResponse
    {
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $precision = $request->input('precision_metres');
        $derogation = $request->boolean('derogation');
        $motif = null;

        $aDesCoordonnees = $latitude !== null && $longitude !== null && $latitude !== '' && $longitude !== '';

        if ($aDesCoordonnees) {
            if (! is_numeric($latitude) || ! is_numeric($longitude)
                || (float) $latitude < -90 || (float) $latitude > 90
                || (float) $longitude < -180 || (float) $longitude > 180) {
                return response()->json([
                    'error' => 'Les coordonnées GPS sont invalides.',
                    'code' => 'gps_invalid',
                ], 422);
            }
        }

        if ($livraison->geolocalisation && ! $aDesCoordonnees) {
            if (! $derogation) {
                return response()->json([
                    'error' => 'La position GPS est obligatoire pour cette action.',
                    'code' => 'gps_required',
                ], 422);
            }

            if (! $request->user()->isSupervisor()) {
                return response()->json([
                    'error' => 'Seul un superviseur peut autoriser une dérogation GPS.',
                    'code' => 'gps_derogation_forbidden',
                ], 403);
            }

            $motif = trim((string) $request->input('motif_derogation'));

            if ($motif === '') {
                return response()->json([
                    'error' => 'Le motif de dérogation GPS est obligatoire.',
                    'code' => 'gps_derogation_motif_required',
                ], 422);
            }
        }

        if (! $livraison->geolocalisation) {
            $derogation = false;
            $motif = null;
        }

        if (! $aDesCoordonnees && ! $derogation) {
            return null;
        }

        LivraisonPosition::create([
            'livraison_id' => $livraison->id, 'livraison_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('livraisons', $livraison->id),
            'livraison_point_id' => $point?->id,
            'user_id' => $request->user()->id,
            'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()->id),
            'action' => $action,
            'latitude' => $aDesCoordonnees ? $latitude : null,
            'longitude' => $aDesCoordonnees ? $longitude : null,
            'precision_metres' => $aDesCoordonnees && is_numeric($precision) ? (int) $precision : null,
            'derogation' => $derogation,
            'motif_derogation' => $motif,
        ]);

        return null;
    }

    /**
     * Applique les filtres de recherche et de statut.
     */
    private function appliquerFiltres(Builder $query, Request $request): void
    {
        if ($request->filled('recherche')) {
            $recherche = $request->string('recherche')->toString();

            $query->where(function (Builder $q) use ($recherche): void {
                $q->where('code_livraison', 'like', "%{$recherche}%")
                    ->orWhereHas('client', function (Builder $clientQuery) use ($recherche): void {
                        $clientQuery->where('nom', 'like', "%{$recherche}%");
                    })
                    ->orWhereHas('tournee', function (Builder $tourneeQuery) use ($recherche): void {
                        $tourneeQuery->where('code_tournee', 'like', "%{$recherche}%");
                    });
            });
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->string('statut')->toString());
        }
    }

    /**
     * Restreint la requête aux livraisons du livreur connecté.
     */
    private function appliquerPorteeLivreur(Builder $query, ?User $user): void
    {
        if (! $user) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($this->estLivreur($user)) {
            $query->where('transporteur_uuid', \App\Services\UuidForeignKeyResolver::keyValue('transporteurs', $user->authenticatableIdentifier()));

            return;
        }

        if ($user->canViewAllAgencies()) {
            return;
        }

        if ($this->estChefLogistique($user)) {
            $agenceId = $user->getAgenceId();
            $validAgencyIds = \App\Models\Agence::getValidAgencyIds();

            if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                $query->where(function (Builder $q) use ($agenceId): void {
                    $q->whereHas('bordereau', function ($bordereauQuery) use ($agenceId): void {
                        $bordereauQuery->where(
                            \App\Services\UuidForeignKeyResolver::columnFor('bordereaux_livraison', 'agence_uuid'),
                            \App\Services\UuidForeignKeyResolver::pivotValue('bordereaux_livraison', 'agence_uuid', 'agences', $agenceId)
                        );
                    })->orWhereHas('tournee', function ($tourneeQuery) use ($agenceId): void {
                        $tourneeQuery->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
                    });
                });

                return;
            }
        }

        $query->whereRaw('1 = 0');
    }

    private function estLivreur(User $user): bool
    {
        return $user->authenticatable_type === Transporteur::class && $user->authenticatableIdentifier() !== null;
    }

    private function estChefLogistique(User $user): bool
    {
        return $user->hasRole('logisticien_en_chef');
    }

    private function peutAcceder(?User $user, Livraison $livraison): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->estLivreur($user)) {
            $transporteur = \App\Services\UuidForeignKeyResolver::keyValue('transporteurs', $user->authenticatableIdentifier());
            $livraisonTransporteur = \App\Services\UuidForeignKeyResolver::keyValue('transporteurs', $livraison->getAttribute('transporteur_uuid') ?? $livraison->transporteur_id);

            return (string) $transporteur === (string) $livraisonTransporteur;
        }

        if ($user->canViewAllAgencies()) {
            return true;
        }

        if ($this->estChefLogistique($user)) {
            $agenceId = $user->getAgenceId();
            if (! $agenceId) {
                return false;
            }

            $livraison->loadMissing(['bordereau', 'tournee']);
            $bordereauAgence = $livraison->bordereau?->agence_id;
            $tourneeAgence = $livraison->tournee?->agence_id;

            return (int) $bordereauAgence === (int) $agenceId || (int) $tourneeAgence === (int) $agenceId;
        }

        return false;
    }

    /**
     * Représentation d'une livraison pour le module de suivi.
     *
     * @return array<string, mixed>
     */
    private function formaterLivraison(Livraison $livraison, bool $detail = false): array
    {
        $points = $livraison->points;

        $data = [
            'id' => $livraison->id,
            'code_livraison' => $livraison->code_livraison,
            'date_livraison' => optional($livraison->date_livraison)->format('d/m/Y'),
            'date_prevue' => optional($livraison->date_prevue)->format('d/m/Y'),
            'statut' => $livraison->statut,
            'type_livraison' => $livraison->type_livraison,
            'mode_livraison' => $livraison->mode_livraison ?? 'directe',
            'geolocalisation' => (bool) $livraison->geolocalisation,
            'adresse_livraison' => $livraison->adresse_livraison,
            'contact_livraison' => $livraison->contact_livraison,
            'observations' => $livraison->observations,
            'client' => $livraison->client?->nom,
            'bordereau_id' => $livraison->bordereau_id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau_id),
            'bordereau_reference' => $livraison->bordereau?->numero_bordereau,
            'transporteur' => $livraison->transporteur?->nom,
            'transporteur_id' => $livraison->transporteur_id, 'transporteur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('transporteurs', $livraison->transporteur_id),
            'tournee_id' => $livraison->tournee_id,
            'ordre_tournee' => $livraison->ordre_tournee,
            'tournee' => $livraison->relationLoaded('tournee') && $livraison->tournee
                ? [
                    'id' => $livraison->tournee->id,
                    'code_tournee' => $livraison->tournee->code_tournee,
                    'statut' => $livraison->tournee->statut,
                    'date_tournee' => optional($livraison->tournee->date_tournee)->format('d/m/Y'),
                ]
                : null,
            'rapport_livraison' => $livraison->rapport_livraison,
            'receptionnaire' => $livraison->receptionnaire,
            'progression' => $livraison->progression,
            'points_total' => $points->count(),
            'points_valides' => $points->filter(fn (LivraisonPoint $point): bool => $point->estValide())->count(),
            'date_debut' => optional($livraison->date_debut)->toIso8601String(),
            'date_effective' => optional($livraison->date_effective)->toIso8601String(),
            'points' => $points->sortBy('ordre')->values()->map(fn (LivraisonPoint $point): array => $this->formaterPoint($point, $detail)),
        ];

        if ($detail) {
            $data['positions'] = $livraison->positions
                ->sortByDesc('created_at')
                ->values()
                ->map(fn (LivraisonPosition $position): array => [
                    'id' => $position->id,
                    'action' => $position->action,
                    'latitude' => $position->latitude,
                    'longitude' => $position->longitude,
                    'precision_metres' => $position->precision_metres,
                    'derogation' => $position->derogation,
                    'motif_derogation' => $position->motif_derogation,
                    'user' => $position->user?->name,
                    'created_at' => optional($position->created_at)->toIso8601String(),
                ]);

            $data['articles'] = $livraison->articles->map(fn ($ligne): array => [
                'id' => $ligne->id,
                'article_id' => $ligne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                'article' => $ligne->article?->nom,
                'quantite' => $ligne->quantite,
                'quantite_livree' => $ligne->quantite_livree,
                'type_unite' => $ligne->type_unite,
                'conditionnement' => $ligne->conditionnement,
                'remarques' => $ligne->remarques,
                'statut' => $ligne->statut,
            ]);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formaterPoint(LivraisonPoint $point, bool $detail): array
    {
        $data = [
            'id' => $point->id,
            'ordre' => $point->ordre,
            'libelle' => $point->libelle,
            'adresse' => $point->adresse,
            'contact' => $point->contact,
            'statut' => $point->statut,
            'date_prevue' => optional($point->date_prevue)->toIso8601String(),
            'date_validation' => optional($point->date_validation)->toIso8601String(),
            'latitude' => $point->latitude,
            'longitude' => $point->longitude,
            'precision_metres' => $point->precision_metres,
            'rapport' => $point->rapport,
            'receptionnaire' => $point->receptionnaire,
            'valide_par' => $point->valideur?->name, 'valide_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $point->valideur?->name),
        ];

        if ($detail) {
            $data['articles'] = $point->articles->map(fn ($allocation): array => [
                'id' => $allocation->id,
                'article_id' => $allocation->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $allocation->article_id),
                'article' => $allocation->article ? ['nom' => $allocation->article->nom] : null,
                'quantite' => $allocation->quantite,
                'quantite_livree' => $allocation->quantite_livree,
                'type_unite' => $allocation->type_unite,
                'conditionnement' => $allocation->conditionnement,
                'remarques' => $allocation->remarques,
            ]);
        }

        return $data;
    }
}
