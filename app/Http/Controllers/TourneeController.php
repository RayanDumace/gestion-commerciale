<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTourneeDepuisLivraisonsRequest;
use App\Http\Requests\StoreTourneeRequest;
use App\Http\Requests\TerminerArretTourneeRequest;
use App\Models\ActivityLog;
use App\Models\Agence;
use App\Models\BordereauLivraison;
use App\Models\Livraison;
use App\Models\Tournee;
use App\Services\LivraisonCreationService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Une tournée est un ordre de mission regroupant plusieurs livraisons.
 * Chaque livraison correspond à un seul bordereau et à un seul arrêt,
 * avec son propre rapport de livraison.
 */
class TourneeController extends Controller
{
    public function __construct(private readonly LivraisonCreationService $livraisonCreationService) {}

    /**
     * Liste paginée des tournées.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Tournee::query()
                ->with(['transporteur', 'agence', 'livraisons.bordereau', 'livraisons.client']);

            $this->appliquerPorteeAgence($query);

            if ($request->filled('recherche')) {
                $recherche = $request->string('recherche')->toString();
                $query->where(function ($q) use ($recherche): void {
                    $q->where('code_tournee', 'like', "%{$recherche}%")
                        ->orWhereHas('transporteur', fn ($transporteur) => $transporteur->where('nom', 'like', "%{$recherche}%"))
                        ->orWhereHas('livraisons.client', fn ($client) => $client->where('nom', 'like', "%{$recherche}%"));
                });
            }

            if ($request->filled('statut')) {
                $query->where('statut', $request->string('statut')->toString());
            }

            if ($request->filled('date_debut')) {
                $query->where('date_tournee', '>=', $request->date('date_debut'));
            }

            if ($request->filled('date_fin')) {
                $query->where('date_tournee', '<=', $request->date('date_fin'));
            }

            $query->orderByDesc('date_tournee')->orderByDesc('id');

            $formater = fn (Tournee $tournee): array => $this->formaterTournee($tournee);

            if ($request->boolean('paginate')) {
                $parPage = (int) $request->integer('per_page', 10);
                $parPage = $parPage > 0 ? min($parPage, 100) : 10;

                $paginateur = $query->paginate($parPage);
                $paginateur->through($formater);

                return response()->json($paginateur);
            }

            return response()->json($query->get()->map($formater));
        } catch (\Exception $e) {
            Log::error('Erreur chargement tournées: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors du chargement des tournées'], 500);
        }
    }

    /**
     * Statistiques des tournées.
     */
    public function statistiques(): JsonResponse
    {
        try {
            $query = Tournee::query();
            $this->appliquerPorteeAgence($query);

            $lignes = (clone $query)
                ->selectRaw('COUNT(*) as total_tournees')
                ->selectRaw("SUM(CASE WHEN statut = 'brouillon' THEN 1 ELSE 0 END) as tournees_brouillon")
                ->selectRaw("SUM(CASE WHEN statut = 'planifiee' THEN 1 ELSE 0 END) as tournees_planifiees")
                ->selectRaw("SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as tournees_en_cours")
                ->selectRaw("SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as tournees_terminees")
                ->selectRaw("SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as tournees_annulees")
                ->first();

            return response()->json([
                'total_tournees' => (int) ($lignes->total_tournees ?? 0),
                'tournees_brouillon' => (int) ($lignes->tournees_brouillon ?? 0),
                'tournees_planifiees' => (int) ($lignes->tournees_planifiees ?? 0),
                'tournees_en_cours' => (int) ($lignes->tournees_en_cours ?? 0),
                'tournees_terminees' => (int) ($lignes->tournees_terminees ?? 0),
                'tournees_annulees' => (int) ($lignes->tournees_annulees ?? 0),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur statistiques tournées: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    /**
     * Créer une tournée et une livraison par arrêt (donc un bordereau par livraison).
     */
    public function store(StoreTourneeRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $tableBordereaux = 'bordereaux_livraison';
            $cleBordereaux = UuidForeignKeyResolver::keyColumn($tableBordereaux);
            $arrets = array_values($data['arrets']);
            $identifiantsBordereaux = UuidForeignKeyResolver::keyValues(
                $tableBordereaux,
                collect($arrets)->pluck('bordereau_id')->filter()->merge(
                    collect($arrets)->pluck('bordereau_uuid')->filter()
                )->all()
            );

            $bordereaux = BordereauLivraison::query()
                ->whereIn($cleBordereaux, $identifiantsBordereaux)
                ->get()
                ->keyBy(fn (BordereauLivraison $bordereau): string => (string) $bordereau->getAttribute($cleBordereaux));

            $agenceId = $request->user()?->getAgenceId()
                ?? $bordereaux->first()?->agence_id;

            $tournee = DB::transaction(function () use ($arrets, $bordereaux, $agenceId, $tableBordereaux, $data): Tournee {
                $attributsTournee = UuidForeignKeyResolver::pivotAttributes('tournees', [
                    'code_tournee' => $this->genererCodeTournee($data['date_tournee']),
                    'date_tournee' => $data['date_tournee'],
                    'agence_id' => $agenceId,
                    'agence_uuid' => UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                    'transporteur_id' => $data['transporteur_id'] ?? null,
                    'transporteur_uuid' => $data['transporteur_uuid'] ?? null,
                    'statut' => Tournee::STATUT_PLANIFIEE,
                    'geolocalisation' => (bool) ($data['geolocalisation'] ?? false),
                    'observations' => $data['observations'] ?? null,
                ]);

                $tournee = Tournee::create($attributsTournee);

                foreach ($arrets as $index => $arret) {
                    $cleBordereau = (string) UuidForeignKeyResolver::keyValue(
                        $tableBordereaux,
                        $arret['bordereau_id'] ?? $arret['bordereau_uuid'] ?? null
                    );
                    $bordereau = $bordereaux->get($cleBordereau);

                    if (! $bordereau) {
                        throw ValidationException::withMessages([
                            'arrets' => 'Le bordereau sélectionné est introuvable.',
                        ]);
                    }

                    $this->livraisonCreationService->creer($bordereau, $arret['articles'] ?? [], [
                        'date_livraison' => $data['date_tournee'],
                        'date_prevue' => $arret['date_prevue'] ?? $data['date_tournee'],
                        'adresse_livraison' => $arret['adresse_livraison'] ?? null,
                        'contact_livraison' => $arret['contact_livraison'] ?? null,
                        'type_livraison' => $arret['type_livraison'] ?? 'complete',
                        'observations' => $arret['observations'] ?? null,
                        'transporteur_id' => $data['transporteur_id'] ?? null,
                        'transporteur_uuid' => $data['transporteur_uuid'] ?? null,
                        'tournee_id' => $tournee->id,
                        'ordre_tournee' => $index + 1,
                        'statut' => 'en_preparation',
                    ]);
                }

                return $tournee;
            });

            ActivityLog::log(
                action: 'created',
                user: $request->user(),
                model: $tournee,
                description: "Tournée créée ({$tournee->code_tournee})",
                properties: [
                    'code_tournee' => $tournee->code_tournee,
                    'nombre_arrets' => count($data['arrets']),
                ]
            );

            return response()->json($this->chargerTournee($tournee), 201);
        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Erreur de validation',
                'details' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur création tournée: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la création de la tournée: '.$e->getMessage()], 500);
        }
    }

    /**
     * Créer une tournée à partir de livraisons existantes.
     *
     * Chaque livraison sélectionnée devient un arrêt de la tournée, ce qui
     * permet de conserver les quantités de stock déjà ajustées sur celles-ci.
     */
    public function storeDepuisLivraisons(StoreTourneeDepuisLivraisonsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $livraisonIds = [];
        foreach ($data['livraison_ids'] ?? [] as $identifiantLivraison) {
            $livraison = UuidForeignKeyResolver::findModel(Livraison::class, $identifiantLivraison);
            if ($livraison && ! in_array($livraison->getKey(), $livraisonIds, true)) {
                $livraisonIds[] = $livraison->getKey();
            }
        }
        $coordonnees = collect($data['points'] ?? [])->keyBy(function (array $point): mixed {
            return UuidForeignKeyResolver::idForUuid(
                'livraisons',
                $point['livraison_id'] ?? $point['livraison_uuid'] ?? null
            );
        });

        try {
            $livraisons = Livraison::with(['bordereau', 'client'])
                ->whereIn('id', $livraisonIds)
                ->get()
                ->keyBy('id');

            if ($livraisons->count() !== count($livraisonIds)) {
                throw ValidationException::withMessages([
                    'livraison_ids' => 'Une ou plusieurs livraisons sélectionnées sont introuvables.',
                ]);
            }

            $agenceId = $request->user()?->getAgenceId();

            foreach ($livraisonIds as $livraisonId) {
                $livraison = $livraisons->get($livraisonId);

                if ($livraison->tournee_id !== null) {
                    throw ValidationException::withMessages([
                        'livraison_ids' => "La livraison {$livraison->code_livraison} appartient déjà à une tournée.",
                    ]);
                }

                if (! in_array($livraison->statut, ['en_preparation', 'assignee'], true)) {
                    throw ValidationException::withMessages([
                        'livraison_ids' => "La livraison {$livraison->code_livraison} n'est plus en préparation.",
                    ]);
                }

                $agenceLivraison = $livraison->bordereau?->agence_id;

                if ($agenceId && $agenceLivraison && (int) $agenceId !== (int) $agenceLivraison) {
                    throw ValidationException::withMessages([
                        'livraison_ids' => "La livraison {$livraison->code_livraison} appartient à une autre agence.",
                    ]);
                }
            }

            $tournee = DB::transaction(function () use ($data, $livraisonIds, $livraisons, $agenceId, $coordonnees): Tournee {
                $tournee = Tournee::create([
                    'code_tournee' => $this->genererCodeTournee($data['date_tournee']),
                    'date_tournee' => $data['date_tournee'],
                    'agence_id' => $agenceId ?? $livraisons->first()?->bordereau?->agence_id,
                    'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId ?? $livraisons->first()?->bordereau?->agence_id),
                    'transporteur_id' => $data['transporteur_id'],
                    'transporteur_uuid' => $data['transporteur_uuid'] ?? null,
                    'statut' => Tournee::STATUT_PLANIFIEE,
                    'geolocalisation' => (bool) ($data['geolocalisation'] ?? false),
                    'observations' => $data['observations'] ?? null,
                ]);

                foreach ($livraisonIds as $index => $livraisonId) {
                    $livraison = $livraisons->get($livraisonId);
                    $coordonnee = $coordonnees->get($livraisonId);

                    $livraison->update([
                        'tournee_id' => $tournee->id,
                        'ordre_tournee' => $index + 1,
                        'transporteur_id' => $data['transporteur_id'],
                        'transporteur_uuid' => $data['transporteur_uuid'] ?? null,
                        'date_livraison' => $data['date_tournee'],
                        'geolocalisation' => (bool) ($data['geolocalisation'] ?? false),
                        'adresse_livraison' => $coordonnee['adresse_livraison'] ?? $livraison->adresse_livraison,
                        'contact_livraison' => $coordonnee['contact_livraison'] ?? $livraison->contact_livraison,
                        'statut' => 'assignee',
                    ]);
                }

                return $tournee;
            });

            ActivityLog::log(
                action: 'created',
                user: $request->user(),
                model: $tournee,
                description: "Tournée créée depuis les livraisons existantes ({$tournee->code_tournee})",
                properties: [
                    'code_tournee' => $tournee->code_tournee,
                    'nombre_arrets' => count($livraisonIds),
                    'livraison_ids' => $livraisonIds,
                ]
            );

            return response()->json($this->chargerTournee($tournee), 201);
        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Erreur de validation',
                'details' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur création tournée depuis livraisons: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la création de la tournée: '.$e->getMessage()], 500);
        }
    }

    /**
     * Détail d'une tournée avec ses arrêts.
     */
    public function show(Tournee $tournee): JsonResponse
    {
        return response()->json($this->chargerTournee($tournee));
    }

    /**
     * Démarrer la tournée : tous les arrêts passent en cours et le stock sort.
     */
    public function commencer(Request $request, Tournee $tournee): JsonResponse
    {
        if (! in_array($tournee->statut, [Tournee::STATUT_BROUILLON, Tournee::STATUT_PLANIFIEE], true)) {
            return response()->json(['error' => 'Cette tournée ne peut plus être démarrée'], 400);
        }

        $tournee->load('livraisons');

        if ($tournee->livraisons->isEmpty()) {
            return response()->json(['error' => 'Impossible de démarrer une tournée sans arrêt'], 422);
        }

        try {
            DB::beginTransaction();

            $tournee->update([
                'statut' => Tournee::STATUT_EN_COURS,
                'date_debut' => now(),
                'commence_par' => $request->user()?->id,
                'commence_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()?->id),
            ]);

            $controleurLivraison = app(LivraisonController::class);

            foreach ($tournee->livraisons as $livraison) {
                if (! in_array($livraison->statut, Tournee::STATUTS_ARRET_ACTIFS, true)) {
                    continue;
                }

                $response = $controleurLivraison->commencer($request, $livraison);

                if ($response->getStatusCode() >= 400) {
                    $message = $response->getData(true)['error'] ?? 'Erreur lors du démarrage de la livraison.';

                    throw new \RuntimeException($message);
                }
            }

            DB::commit();

            ActivityLog::log(
                action: 'updated',
                user: $request->user(),
                model: $tournee,
                description: "Tournée démarrée ({$tournee->code_tournee})",
                properties: ['code_tournee' => $tournee->code_tournee]
            );

            return response()->json([
                'message' => 'Tournée démarrée avec succès.',
                'tournee' => $this->chargerTournee($tournee->fresh()),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur démarrage tournée: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors du démarrage de la tournée: '.$e->getMessage()], 500);
        }
    }

    /**
     * Clôturer un arrêt : son bordereau devient livré (ou partiel / en échec).
     */
    public function terminerArret(TerminerArretTourneeRequest $request, Tournee $tournee, Livraison $livraison): JsonResponse
    {
        if ($livraison->tournee_id !== $tournee->id) {
            return response()->json(['error' => 'Cet arrêt n\'appartient pas à cette tournée'], 404);
        }

        if ($tournee->statut !== Tournee::STATUT_EN_COURS) {
            return response()->json(['error' => 'La tournée doit être en cours pour clôturer un arrêt'], 400);
        }

        if (! in_array($livraison->statut, Tournee::STATUTS_ARRET_ACTIFS, true)) {
            return response()->json(['error' => 'Cet arrêt est déjà clôturé'], 400);
        }

        $data = $request->validated();
        $resultat = $data['resultat'] ?? 'livre';

        try {
            DB::beginTransaction();

            $livraison->load('articles.article', 'bordereau');
            $this->livraisonCreationService->chargerArticles($livraison->bordereau);

            if ($resultat === 'echec') {
                $this->marquerArretEnEchec($request, $livraison, $data);
            } else {
                $this->cloturerArret($livraison, $data, $resultat);
            }

            $this->cloturerTourneeSiComplete($tournee, $request);

            DB::commit();

            ActivityLog::log(
                action: 'updated',
                user: $request->user(),
                model: $livraison,
                description: "Arrêt clôturé ({$livraison->code_livraison}) - {$resultat}",
                properties: [
                    'code_livraison' => $livraison->code_livraison,
                    'resultat' => $resultat,
                ]
            );

            return response()->json([
                'message' => 'Arrêt clôturé avec succès.',
                'tournee' => $this->chargerTournee($tournee->fresh()),
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();

            return response()->json(['error' => 'Erreur de validation', 'details' => $e->errors()], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur clôture arrêt tournée: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de la clôture de l\'arrêt: '.$e->getMessage()], 500);
        }
    }

    /**
     * Terminer la tournée lorsque tous les arrêts sont clôturés.
     */
    public function terminer(Request $request, Tournee $tournee): JsonResponse
    {
        if ($tournee->statut !== Tournee::STATUT_EN_COURS) {
            return response()->json(['error' => 'Seules les tournées en cours peuvent être terminées'], 400);
        }

        $tournee->load('livraisons');

        $arretsActifs = $tournee->livraisons
            ->filter(fn (Livraison $livraison): bool => ! in_array($livraison->statut, Tournee::STATUTS_ARRET_TERMINAUX, true));

        if ($arretsActifs->isNotEmpty()) {
            return response()->json([
                'error' => 'Tous les arrêts doivent être clôturés avant de terminer la tournée.',
                'arrets_restants' => $arretsActifs->pluck('code_livraison')->values(),
            ], 422);
        }

        $tournee->update([
            'statut' => Tournee::STATUT_TERMINEE,
            'date_effective' => now(),
            'termine_par' => $request->user()?->id,
            'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()?->id),
        ]);

        ActivityLog::log(
            action: 'updated',
            user: $request->user(),
            model: $tournee,
            description: "Tournée terminée ({$tournee->code_tournee})",
            properties: ['code_tournee' => $tournee->code_tournee]
        );

        return response()->json([
            'message' => 'Tournée terminée avec succès.',
            'tournee' => $this->chargerTournee($tournee->fresh()),
        ]);
    }

    /**
     * Annuler la tournée et toutes ses livraisons encore actives.
     */
    public function annuler(Request $request, Tournee $tournee): JsonResponse
    {
        if (in_array($tournee->statut, [Tournee::STATUT_TERMINEE, Tournee::STATUT_ANNULEE], true)) {
            return response()->json(['error' => 'Cette tournée ne peut plus être annulée'], 400);
        }

        $data = $request->validate([
            'motif' => ['required', 'string', 'max:500'],
        ]);

        $tournee->load('livraisons');

        try {
            DB::beginTransaction();

            $controleurLivraison = app(LivraisonController::class);

            foreach ($tournee->livraisons as $livraison) {
                if (! in_array($livraison->statut, Tournee::STATUTS_ARRET_ACTIFS, true)) {
                    continue;
                }

                $response = $controleurLivraison->annuler(new Request(['motif' => $data['motif']]), $livraison);

                if ($response->getStatusCode() >= 400) {
                    $message = $response->getData(true)['error'] ?? 'Erreur lors de l\'annulation d\'une livraison.';

                    throw new \RuntimeException($message);
                }
            }

            $tournee->update([
                'statut' => Tournee::STATUT_ANNULEE,
                'annule_par' => $request->user()?->id,
                'annule_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()?->id),
                'date_annulation' => now(),
                'motif_annulation' => $data['motif'],
            ]);

            DB::commit();

            ActivityLog::log(
                action: 'updated',
                user: $request->user(),
                model: $tournee,
                description: "Tournée annulée ({$tournee->code_tournee})",
                properties: ['code_tournee' => $tournee->code_tournee, 'motif' => $data['motif']]
            );

            return response()->json([
                'message' => 'Tournée annulée avec succès.',
                'tournee' => $this->chargerTournee($tournee->fresh()),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur annulation tournée: '.$e->getMessage());

            return response()->json(['error' => 'Erreur lors de l\'annulation de la tournée: '.$e->getMessage()], 500);
        }
    }

    /**
     * Feuille de route PDF de la tournée.
     */
    public function pdf(Tournee $tournee)
    {
        if (! auth()->check()) {
            return response()->json(['error' => 'Non authentifié'], 401);
        }

        $tournee->load([
            'agence',
            'transporteur',
            'livraisons.bordereau',
            'livraisons.client',
            'livraisons.articles.article',
        ]);

        $log = ActivityLog::log(
            action: 'exported',
            user: auth()->user(),
            description: "Export PDF feuille de route ({$tournee->code_tournee})",
            properties: [
                'tournee_id' => $tournee->id,
                'code_tournee' => $tournee->code_tournee,
                'exported_at' => now()->toISOString(),
            ]
        );

        $codeDocument = $log->code;
        $properties = $log->properties ?? [];
        $properties['code_document'] = $codeDocument;
        $log->update(['properties' => $properties]);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.feuille-route', [
            'tournee' => $tournee,
            'entreprise' => \App\Models\ParametreSociete::first(),
            'code_document' => $codeDocument,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('feuille_route_'.$codeDocument.'.pdf');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cloturerArret(Livraison $livraison, array $data, string $resultat): void
    {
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

        $livraison->update([
            'statut' => $resultatFinal,
            'rapport_livraison' => $data['rapport'],
            'receptionnaire' => $data['receptionnaire'] ?? null,
            'signature_client' => $data['signature_client'] ?? $livraison->signature_client,
            'geolocalisation' => $livraison->geolocalisation || isset($data['latitude'], $data['longitude']),
            'date_effective' => now(),
            'heure_effective' => now(),
            'termine_par' => auth()->id(),
            'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', auth()->id()),
        ]);

        $statutBordereau = $resultatFinal === 'terminee' ? 'livre' : 'partiel';

        $livraison->bordereau->update(['statut' => $statutBordereau]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function marquerArretEnEchec(Request $request, Livraison $livraison, array $data): void
    {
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
            'termine_par' => $request->user()?->id,
            'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()?->id),
        ]);
    }

    private function cloturerTourneeSiComplete(Tournee $tournee, Request $request): void
    {
        $tournee->load('livraisons');

        $restants = $tournee->livraisons
            ->filter(fn (Livraison $livraison): bool => ! in_array($livraison->statut, Tournee::STATUTS_ARRET_TERMINAUX, true));

        if ($restants->isNotEmpty()) {
            return;
        }

        $tournee->update([
            'statut' => Tournee::STATUT_TERMINEE,
            'date_effective' => now(),
            'termine_par' => $request->user()?->id,
            'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->user()?->id),
        ]);
    }

    private function chargerTournee(Tournee $tournee): array
    {
        $tournee->load([
            'agence',
            'transporteur',
            'commenceur',
            'termineur',
            'annuleur',
            'livraisons.bordereau',
            'livraisons.client',
            'livraisons.transporteur',
            'livraisons.articles.article',
        ])->loadCount('livraisons');

        return $this->formaterTournee($tournee, true);
    }

    private function formaterTournee(Tournee $tournee, bool $avecArrets = false): array
    {
        $livraisons = $tournee->relationLoaded('livraisons') ? $tournee->livraisons : collect();

        $data = [
            'id' => $tournee->id,
            'code_tournee' => $tournee->code_tournee,
            'date_tournee' => $tournee->date_tournee?->format('d/m/Y'),
            'date_tournee_iso' => $tournee->date_tournee?->toDateString(),
            'agence_id' => $tournee->agence_id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $tournee->agence_id),
            'agence' => $tournee->relationLoaded('agence') ? $tournee->agence?->libelle : null,
            'transporteur_id' => $tournee->transporteur_id, 'transporteur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('transporteurs', $tournee->transporteur_id),
            'transporteur' => $tournee->relationLoaded('transporteur') ? $tournee->transporteur?->nom : null,
            'statut' => $tournee->statut,
            'geolocalisation' => (bool) $tournee->geolocalisation,
            'observations' => $tournee->observations,
            'nombre_arrets' => $livraisons->count(),
            'arrets_termines' => $livraisons
                ->filter(fn (Livraison $livraison): bool => in_array($livraison->statut, Tournee::STATUTS_ARRET_TERMINAUX, true))
                ->count(),
            'progression' => $tournee->progression,
            'date_debut' => $tournee->date_debut?->toIso8601String(),
            'date_effective' => $tournee->date_effective?->toIso8601String(),
            'date_annulation' => $tournee->date_annulation?->toIso8601String(),
            'motif_annulation' => $tournee->motif_annulation,
            'commence_par' => $tournee->relationLoaded('commenceur') ? $tournee->commenceur?->name : null,
            'commence_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $tournee->relationLoaded('commenceur') ? $tournee->commenceur?->name : null),
            'termine_par' => $tournee->relationLoaded('termineur') ? $tournee->termineur?->name : null,
            'termine_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $tournee->relationLoaded('termineur') ? $tournee->termineur?->name : null),
            'annule_par' => $tournee->relationLoaded('annuleur') ? $tournee->annuleur?->name : null,
            'annule_par_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $tournee->relationLoaded('annuleur') ? $tournee->annuleur?->name : null),
        ];

        if ($avecArrets) {
            $data['arrets'] = $livraisons->map(fn (Livraison $livraison): array => [
                'id' => $livraison->id,
                'code_livraison' => $livraison->code_livraison,
                'ordre_tournee' => $livraison->ordre_tournee,
                'statut' => $livraison->statut,
                'bordereau_id' => $livraison->bordereau_id, 'bordereau_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('bordereaux_livraison', $livraison->bordereau_id),
                'bordereau' => $livraison->bordereau?->numero_bordereau,
                'client_id' => $livraison->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $livraison->client_id),
                'client' => $livraison->client?->nom,
                'adresse_livraison' => $livraison->adresse_livraison,
                'contact_livraison' => $livraison->contact_livraison,
                'date_prevue' => $livraison->date_prevue?->format('d/m/Y'),
                'date_effective' => $livraison->date_effective?->toIso8601String(),
                'rapport_livraison' => $livraison->rapport_livraison,
                'receptionnaire' => $livraison->receptionnaire,
                'transporteur' => $livraison->relationLoaded('transporteur') ? $livraison->transporteur?->nom : null,
                'articles' => $livraison->relationLoaded('articles')
                    ? $livraison->articles->map(fn ($ligne): array => [
                        'id' => $ligne->id,
                        'article_id' => $ligne->article_id, 'article_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('articles', $ligne->article_id),
                        'article' => $ligne->article?->nom,
                        'quantite' => (int) $ligne->quantite,
                        'quantite_livree' => (int) ($ligne->quantite_livree ?? 0),
                        'type_unite' => $ligne->type_unite,
                        'conditionnement' => $ligne->conditionnement,
                        'statut' => $ligne->statut,
                    ])->values()
                    : [],
            ])->values();
        }

        return $data;
    }

    private function genererCodeTournee(string $date): string
    {
        $prefixe = 'TRN-'.date('Ymd', strtotime($date)).'-';
        $dernier = Tournee::query()
            ->where('code_tournee', 'like', $prefixe.'%')
            ->orderByDesc('code_tournee')
            ->value('code_tournee');

        $sequence = $dernier ? ((int) substr($dernier, -4)) + 1 : 1;

        return $prefixe.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Tournee>  $query
     */
    private function appliquerPorteeAgence($query): void
    {
        $user = auth()->user();
        $validAgencyIds = Agence::getValidAgencyIds();

        if ($user && ! $user->canViewAllAgencies()) {
            $agenceId = $user->getAgenceId();

            if ($agenceId && in_array($agenceId, $validAgencyIds)) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            } else {
                $query->whereRaw('1 = 0');
            }

            return;
        }

        if (! empty($validAgencyIds)) {
            $query->where(function ($q) use ($validAgencyIds): void {
                $q->whereIn('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidsForIds('agences', $validAgencyIds))->orWhereNull('agence_uuid');
            });

            return;
        }

        $query->whereRaw('1 = 0');
    }
}
