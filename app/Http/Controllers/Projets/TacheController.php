<?php

namespace App\Http\Controllers\Projets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projets\AffecterTacheRequest;
use App\Http\Requests\Projets\CloturerTacheRequest;
use App\Http\Requests\Projets\StoreTacheArticleRequest;
use App\Http\Requests\Projets\StoreTacheRequest;
use App\Http\Requests\Projets\UpdateTacheRequest;
use App\Models\EtapeProjet;
use App\Models\Projet;
use App\Models\TacheArticle;
use App\Models\TacheProjet;
use App\Models\TacheUtilisateur;
use App\Models\User;
use App\Services\ProjectManagement\DocumentCodeService;
use App\Services\ProjectManagement\ProjetWorkflowService;
use App\Services\ProjectManagement\StockLinkService;
use App\Support\DataChanges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TacheController extends Controller
{
    public function __construct(
        private readonly DocumentCodeService $codes,
        private readonly ProjetWorkflowService $workflow,
        private readonly StockLinkService $stock,
        private readonly DataChanges $changes
    ) {}

    public function store(StoreTacheRequest $request, EtapeProjet $etape): JsonResponse
    {
        $this->authorize('create', Projet::class);
        $this->assertModifiable($etape->projet);

        $tache = DB::transaction(function () use ($request, $etape): TacheProjet {
            $ordre = (int) ($request->input('ordre') ?? $etape->taches()->max('ordre') + 1);

            return TacheProjet::create([
                'etape_id' => $etape->id,
                'etape_uuid' => $etape->uuid,
                'projet_id' => $etape->projet_id,
                'projet_uuid' => $etape->projet_uuid,
                'code' => $this->codes->tache($etape),
                'libelle' => $request->string('libelle')->toString(),
                'description' => $request->input('description'),
                'ordre' => $ordre,
                'priorite' => $request->input('priorite', 'normale'),
                'date_debut_prevue' => $request->input('date_debut_prevue'),
                'date_fin_prevue' => $request->input('date_fin_prevue'),
                'duree_estimee_minutes' => $request->integer('duree_estimee_minutes', 0),
                'demarrage_auto' => $request->boolean('demarrage_auto', false),
                'statut' => TacheProjet::STATUT_A_FAIRE,
            ]);
        });

        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Tâche ajoutée avec succès.',
            'tache' => $tache,
        ], 201);
    }

    public function update(UpdateTacheRequest $request, TacheProjet $tache): JsonResponse
    {
        $this->authorize('update', $tache);

        $tache->update($request->only([
            'libelle',
            'description',
            'ordre',
            'priorite',
            'date_debut_prevue',
            'date_fin_prevue',
            'duree_estimee_minutes',
            'demarrage_auto',
        ]));
        $tache->increment('version');

        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Tâche mise à jour avec succès.',
            'tache' => $tache->refresh()->load('utilisateurs', 'articles.article'),
        ]);
    }

    public function destroy(TacheProjet $tache): JsonResponse
    {
        $this->authorize('delete', $tache);
        $this->assertModifiable($tache->projet, true);

        DB::transaction(function () use ($tache): void {
            $tache->utilisateurs()->detach();
            $tache->articles()->delete();
            $tache->delete();
        });

        $this->changes->touch('projets');

        return response()->json(['message' => 'Tâche supprimée avec succès.']);
    }

    public function affecter(AffecterTacheRequest $request, TacheProjet $tache): JsonResponse
    {
        $this->authorize('update', $tache);

        $identifiants = collect($request->input('utilisateurs'))->map(fn ($id) => (int) $id)->unique()->all();
        $responsableId = $request->integer('responsable_id') ?: $identifiants[0];
        $utilisateurs = User::query()->whereIn('id', $identifiants)->get(['id', 'uuid']);

        DB::transaction(function () use ($tache, $utilisateurs, $responsableId): void {
            TacheUtilisateur::query()->where('tache_uuid', $tache->uuid)->delete();

            foreach ($utilisateurs as $utilisateur) {
                TacheUtilisateur::create([
                    'tache_id' => $tache->id,
                    'tache_uuid' => $tache->uuid,
                    'user_id' => $utilisateur->id,
                    'user_uuid' => $utilisateur->uuid,
                    'role' => $utilisateur->id === $responsableId
                        ? TacheUtilisateur::ROLE_RESPONSABLE
                        : TacheUtilisateur::ROLE_EXECUTANT,
                ]);
            }
        });

        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Affectation enregistrée avec succès.',
            'utilisateurs' => $tache->refresh()->utilisateurs,
        ]);
    }

    public function articles(StoreTacheArticleRequest $request, TacheProjet $tache): JsonResponse
    {
        $this->authorize('update', $tache);
        $this->assertModifiable($tache->projet);

        DB::transaction(function () use ($request, $tache): void {
            TacheArticle::query()->where('tache_uuid', $tache->uuid)->delete();

            foreach ($request->input('articles') as $ligne) {
                TacheArticle::create([
                    'tache_id' => $tache->id,
                    'tache_uuid' => $tache->uuid,
                    'article_id' => $ligne['article_id'],
                    'quantite_prevue' => $ligne['quantite_prevue'],
                    'retourner_en_fin' => (bool) ($ligne['retourner_en_fin'] ?? false),
                    'unite' => $ligne['unite'] ?? null,
                    'notes' => $ligne['notes'] ?? null,
                ]);
            }
        });

        $this->changes->touch('projets', 'articles');

        return response()->json([
            'message' => 'Articles attribués avec succès.',
            'articles' => $tache->refresh()->articles()->with('article')->get(),
        ]);
    }

    public function demarrer(TacheProjet $tache): JsonResponse
    {
        $this->authorize('demarrer', $tache);

        $tache = $this->workflow->demarrerTache($tache);
        $this->changes->touch('projets', 'stock');

        return response()->json([
            'message' => 'Tâche démarrée. Le bon de sortie a été généré.',
            'tache' => $tache->load('utilisateurs', 'articles.article'),
            'documents' => $this->stock->documents($tache),
        ]);
    }

    public function cloturer(CloturerTacheRequest $request, TacheProjet $tache): JsonResponse
    {
        $this->authorize('cloturer', $tache);

        $rapport = $this->workflow->cloturerTache($tache, $request->validated());
        $this->changes->touch('projets', 'stock');

        return response()->json([
            'message' => 'Tâche clôturée avec succès.',
            'rapport' => $rapport,
            'tache' => $tache->refresh(),
            'documents' => $this->stock->documents($tache),
        ]);
    }

    public function documents(TacheProjet $tache): JsonResponse
    {
        $this->authorize('view', $tache);

        return response()->json($this->stock->documents($tache));
    }

    public function statut(Request $request, TacheProjet $tache): JsonResponse
    {
        $this->authorize('update', $tache);

        $donnees = $request->validate([
            'statut' => ['required', 'string', 'in:a_faire,en_cours,en_attente_cloture'],
        ]);

        $tache = $this->workflow->changerStatutTache($tache, $donnees['statut']);
        $this->changes->touch('projets', 'stock');

        return response()->json([
            'message' => 'Statut de la tâche mis à jour.',
            'tache' => $tache,
        ]);
    }

    private function assertModifiable(?Projet $projet, bool $pourSuppression = false): void
    {
        if ($projet === null) {
            return;
        }

        $autorise = $pourSuppression ? $projet->peutEtreSupprime() : $projet->peutEtreModifie();

        if (! $autorise) {
            throw ValidationException::withMessages([
                'projet' => $pourSuppression
                    ? 'La structure d’un projet démarré ne peut plus être supprimée.'
                    : 'Ce projet ne peut plus être modifié.',
            ]);
        }
    }
}
