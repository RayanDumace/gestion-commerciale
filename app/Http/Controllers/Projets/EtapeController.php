<?php

namespace App\Http\Controllers\Projets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projets\StoreEtapeRequest;
use App\Http\Requests\Projets\UpdateEtapeRequest;
use App\Models\EtapeProjet;
use App\Models\Projet;
use App\Services\ProjectManagement\DocumentCodeService;
use App\Services\ProjectManagement\TaskSchedulingService;
use App\Support\DataChanges;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EtapeController extends Controller
{
    public function __construct(
        private readonly DocumentCodeService $codes,
        private readonly TaskSchedulingService $scheduling,
        private readonly DataChanges $changes
    ) {}

    public function store(StoreEtapeRequest $request, Projet $projet): JsonResponse
    {
        $this->authorize('create', Projet::class);
        $this->assertModifiable($projet);

        $etape = DB::transaction(function () use ($request, $projet): EtapeProjet {
            $ordre = (int) ($request->input('ordre') ?? $projet->etapes()->max('ordre') + 1);

            return EtapeProjet::create([
                'projet_id' => $projet->id,
                'projet_uuid' => $projet->uuid,
                'code' => $this->codes->etape($projet),
                'libelle' => $request->string('libelle')->toString(),
                'description' => $request->input('description'),
                'ordre' => $ordre,
                'date_debut_prevue' => $request->input('date_debut_prevue'),
                'date_fin_prevue' => $request->input('date_fin_prevue'),
                'statut' => EtapeProjet::STATUT_A_FAIRE,
            ]);
        });

        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Étape ajoutée avec succès.',
            'etape' => $etape,
            'resume' => $this->scheduling->resumeEtape($etape),
        ], 201);
    }

    public function update(UpdateEtapeRequest $request, EtapeProjet $etape): JsonResponse
    {
        $this->authorize('update', $etape->projet);
        $this->assertModifiable($etape->projet);

        $etape->update($request->only([
            'libelle',
            'description',
            'ordre',
            'date_debut_prevue',
            'date_fin_prevue',
        ]));
        $etape->increment('version');

        $this->changes->touch('projets');

        return response()->json([
            'message' => 'Étape mise à jour avec succès.',
            'etape' => $etape->refresh(),
        ]);
    }

    public function destroy(EtapeProjet $etape): JsonResponse
    {
        $this->authorize('update', $etape->projet);
        $this->assertModifiable($etape->projet, true);

        DB::transaction(function () use ($etape): void {
            foreach ($etape->taches as $tache) {
                $tache->utilisateurs()->detach();
                $tache->articles()->delete();
            }
            $etape->taches()->delete();
            $etape->delete();
        });

        $this->changes->touch('projets');

        return response()->json(['message' => 'Étape supprimée avec succès.']);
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
