<?php

namespace App\Http\Controllers\Projets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projets\AnnulerProjetRequest;
use App\Http\Requests\Projets\StoreProjetRequest;
use App\Http\Requests\Projets\UpdateProjetRequest;
use App\Models\Projet;
use App\Services\ProjectManagement\DocumentCodeService;
use App\Services\ProjectManagement\ProjetWorkflowService;
use App\Services\ProjectManagement\TaskSchedulingService;
use App\Support\DataChanges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProjetController extends Controller
{
    public function __construct(
        private readonly DocumentCodeService $codes,
        private readonly ProjetWorkflowService $workflow,
        private readonly TaskSchedulingService $scheduling,
        private readonly DataChanges $changes
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Projet::class);

        $archives = $request->boolean('archives');

        $query = Projet::query()
            ->with(['agence', 'client', 'taches'])
            ->withCount(['etapes', 'taches'])
            ->when($archives, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->string('statut')->toString()))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $q->where(fn ($inner) => $inner->where('libelle', 'like', $search)->orWhere('code', 'like', $search));
            })
            ->latest();

        $projets = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $projets->getCollection()->map(fn (Projet $projet): array => [
                ...$projet->toArray(),
                'resume' => $this->scheduling->resumeProjet($projet),
            ])->all(),
            'meta' => [
                'current_page' => $projets->currentPage(),
                'last_page' => $projets->lastPage(),
                'per_page' => $projets->perPage(),
                'total' => $projets->total(),
            ],
        ]);
    }

    public function codes(string $type): JsonResponse
    {
        $this->authorize('viewAny', Projet::class);

        $code = match ($type) {
            'projet', 'PRJ' => $this->codes->previewProjet(),
            default => null,
        };

        if ($code === null) {
            return response()->json(['message' => 'Type de code inconnu.'], 404);
        }

        return response()->json(['type' => $type, 'code' => $code]);
    }

    public function show(Projet $projet): JsonResponse
    {
        $this->authorize('view', $projet);

        $projet->load([
            'agence',
            'client',
            'etapes.taches.utilisateurs',
            'etapes.taches.articles.article',
            'etapes.taches.rapport',
            'evenements',
        ]);

        return response()->json([
            'projet' => $projet,
            'resume' => $this->scheduling->resumeProjet($projet),
        ]);
    }

    public function store(StoreProjetRequest $request): JsonResponse
    {
        $this->authorize('create', Projet::class);

        $projet = DB::transaction(fn (): Projet => Projet::create([
            'code' => $this->codes->projet(),
            'libelle' => $request->string('libelle')->toString(),
            'description' => $request->input('description'),
            'client_id' => $request->input('client_id'),
            'agence_id' => $request->input('agence_id'),
            'ordre_production_id' => $request->input('ordre_production_id'),
            'date_debut_prevue' => $request->input('date_debut_prevue'),
            'date_fin_prevue' => $request->input('date_fin_prevue'),
            'interruption_auto' => $request->boolean('interruption_auto', false),
            'statut' => Projet::STATUT_BROUILLON,
            'cree_par' => Auth::id(),
        ]));

        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet créé avec succès.',
            'projet' => $projet->load('agence', 'client'),
        ], 201);
    }

    public function update(UpdateProjetRequest $request, Projet $projet): JsonResponse
    {
        $this->authorize('update', $projet);

        $projet->update($request->only([
            'libelle',
            'description',
            'client_id',
            'agence_id',
            'ordre_production_id',
            'date_debut_prevue',
            'date_fin_prevue',
            'interruption_auto',
        ]));
        $projet->increment('version');

        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet mis à jour avec succès.',
            'projet' => $projet->refresh()->load('agence', 'client'),
        ]);
    }

    public function destroy(Projet $projet): JsonResponse
    {
        $this->authorize('delete', $projet);

        if (! $projet->peutEtreSupprime()) {
            abort(403, 'Un projet démarré, terminé ou annulé ne peut pas être supprimé.');
        }

        DB::transaction(function () use ($projet): void {
            foreach ($projet->taches as $tache) {
                $tache->utilisateurs()->detach();
                $tache->articles()->delete();
            }
            $projet->taches()->delete();
            $projet->etapes()->delete();
            $projet->delete();
        });

        $this->changes->touch('projets');

        return response()->json(['message' => 'Projet supprimé avec succès.']);
    }

    public function demarrer(Projet $projet): JsonResponse
    {
        $this->authorize('demarrer', $projet);

        $projet = $this->workflow->demarrer($projet);
        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet démarré avec succès.',
            'projet' => $projet,
        ]);
    }

    public function annuler(AnnulerProjetRequest $request, Projet $projet): JsonResponse
    {
        $this->authorize('annuler', $projet);

        $projet = $this->workflow->annuler($projet, $request->string('motif_annulation')->toString());
        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet annulé avec succès.',
            'projet' => $projet,
        ]);
    }

    public function cloner(Projet $projet): JsonResponse
    {
        $this->authorize('cloner', $projet);

        $copie = $this->workflow->cloner($projet);
        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet cloné avec succès.',
            'projet' => $copie,
        ], 201);
    }

    public function arreter(Request $request, Projet $projet): JsonResponse
    {
        $this->authorize('update', $projet);

        $projet = $this->workflow->arreter($projet, $request->input('motif'));
        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet arrêté avec succès.',
            'projet' => $projet,
        ]);
    }

    public function archiver(Projet $projet): JsonResponse
    {
        $this->authorize('update', $projet);

        $projet = $this->workflow->archiver($projet);
        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet archivé avec succès.',
            'projet' => $projet,
        ]);
    }

    public function desarchiver(Projet $projet): JsonResponse
    {
        $this->authorize('update', $projet);

        $projet = $this->workflow->desarchiver($projet);
        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Projet désarchivé avec succès.',
            'projet' => $projet,
        ]);
    }

    public function gantt(Projet $projet): JsonResponse
    {
        $this->authorize('view', $projet);

        $projet->load(['etapes.taches.utilisateurs', 'etapes.taches.articles']);

        return response()->json([
            'projet' => [
                'uuid' => $projet->uuid,
                'code' => $projet->code,
                'libelle' => $projet->libelle,
                'statut' => $projet->statut,
                'date_debut_prevue' => $projet->date_debut_prevue?->toISOString(),
                'date_fin_prevue' => $projet->date_fin_prevue?->toISOString(),
                'resume' => $this->scheduling->resumeProjet($projet),
            ],
            'etapes' => $projet->etapes->map(fn ($etape): array => [
                'uuid' => $etape->uuid,
                'code' => $etape->code,
                'libelle' => $etape->libelle,
                'statut' => $etape->statut,
                'date_debut_prevue' => $etape->date_debut_prevue?->toISOString(),
                'date_fin_prevue' => $etape->date_fin_prevue?->toISOString(),
                'resume' => $this->scheduling->resumeEtape($etape),
                'taches' => $etape->taches->map(fn ($tache): array => [
                    'uuid' => $tache->uuid,
                    'code' => $tache->code,
                    'libelle' => $tache->libelle,
                    'statut' => $tache->statut,
                    'priorite' => $tache->priorite,
                    'date_debut_prevue' => $tache->date_debut_prevue?->toISOString(),
                    'date_fin_prevue' => $tache->date_fin_prevue?->toISOString(),
                    'date_debut_reelle' => $tache->date_debut_reelle?->toDateString(),
                    'date_fin_reelle' => $tache->date_fin_reelle?->toDateString(),
                    'duree_estimee_minutes' => $tache->duree_estimee_minutes,
                    'duree_reelle_minutes' => $tache->duree_reelle_minutes,
                    'demarrage_auto' => (bool) $tache->demarrage_auto,
                ])->all(),
            ])->all(),
        ]);
    }

    public function board(Projet $projet): JsonResponse
    {
        $this->authorize('view', $projet);

        $projet->load(['taches.utilisateurs', 'taches.etape']);

        $colonnes = [
            'a_faire' => [],
            'en_cours' => [],
            'en_attente_cloture' => [],
            'terminee' => [],
        ];

        foreach ($projet->taches as $tache) {
            $colonnes[$tache->statut][] = [
                'uuid' => $tache->uuid,
                'code' => $tache->code,
                'libelle' => $tache->libelle,
                'priorite' => $tache->priorite,
                'etape' => $tache->etape?->libelle,
                'date_fin_prevue' => $tache->date_fin_prevue?->format('Y-m-d\\TH:i:s'),
                'utilisateurs' => $tache->utilisateurs->map(fn ($user): array => [
                    'uuid' => $user->uuid,
                    'name' => $user->name,
                    'role' => $user->pivot->role,
                ])->all(),
            ];
        }

        return response()->json(['projet' => $projet->only(['uuid', 'code', 'libelle', 'statut']), 'colonnes' => $colonnes]);
    }
}
