<?php

namespace App\Http\Controllers;

use App\Http\Requests\Depreciation\AnnulerDepreciationRequest;
use App\Http\Requests\Depreciation\ReprendreDepreciationRequest;
use App\Http\Requests\Depreciation\StoreDepreciationRequest;
use App\Http\Requests\Depreciation\TypeDepreciationRequest;
use App\Http\Requests\Depreciation\UpdateDepreciationRequest;
use App\Models\Depreciation;
use App\Models\ParametreSociete;
use App\Models\TypeDepreciation;
use App\Services\DepreciationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DepreciationController extends Controller
{
    public function __construct(private readonly DepreciationService $service) {}

    public function pageConstater(): InertiaResponse
    {
        return Inertia::render('viewsExSafe/ConstaterDepreciation');
    }

    public function pageSuivi(): InertiaResponse
    {
        return Inertia::render('viewsExSafe/SuiviDepreciations');
    }

    public function pageParametres(): InertiaResponse
    {
        return Inertia::render('viewsExSafe/ParametresDepreciation');
    }

    public function options(): JsonResponse
    {
        return response()->json($this->service->options());
    }

    public function articles(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'entrepot_id' => ['required', 'integer', 'exists:agences,id'],
            'date' => ['nullable', 'date'],
        ]);

        return response()->json([
            'articles' => $this->service->articlesDisponibles($donnees),
        ]);
    }

    public function donnees(Request $request): JsonResponse
    {
        $filtres = $request->validate([
            'statut' => ['nullable', 'string', 'in:brouillon,validee,annulee'],
            'nature' => ['nullable', 'string', 'in:depreciation,reprise'],
            'entrepot_id' => ['nullable', 'integer', 'exists:agences,id'],
            'type_depreciation_id' => ['nullable', 'integer', 'exists:types_depreciations,id'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date'],
            'recherche' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($this->service->liste(array_filter($filtres, fn ($valeur): bool => $valeur !== null && $valeur !== '')));
    }

    public function store(StoreDepreciationRequest $request): JsonResponse
    {
        $depreciation = $this->service->creer($request->validated(), $request->user()?->id);

        return response()->json([
            'message' => 'Constat de dépréciation enregistré en brouillon.',
            'depreciation' => $this->service->detail($depreciation),
        ], 201);
    }

    public function show(Depreciation $depreciation): JsonResponse
    {
        return response()->json([
            'depreciation' => $this->service->detail($depreciation),
        ]);
    }

    public function update(UpdateDepreciationRequest $request, Depreciation $depreciation): JsonResponse
    {
        $depreciation = $this->service->mettreAJour($depreciation, $request->validated());

        return response()->json([
            'message' => 'Brouillon mis à jour.',
            'depreciation' => $this->service->detail($depreciation),
        ]);
    }

    public function valider(Depreciation $depreciation): JsonResponse
    {
        $depreciation = $this->service->valider($depreciation, request()->user()?->id);

        return response()->json([
            'message' => 'Dépréciation validée et écritures comptables générées.',
            'depreciation' => $this->service->detail($depreciation),
        ]);
    }

    public function annuler(AnnulerDepreciationRequest $request, Depreciation $depreciation): JsonResponse
    {
        $depreciation = $this->service->annuler($depreciation, $request->validated('motif'), $request->user()?->id);

        return response()->json([
            'message' => 'Constat annulé.',
            'depreciation' => $this->service->detail($depreciation),
        ]);
    }

    public function reprendre(ReprendreDepreciationRequest $request, Depreciation $depreciation): JsonResponse
    {
        $reprise = $this->service->reprendre($depreciation, $request->validated(), $request->user()?->id);

        return response()->json([
            'message' => 'Reprise de dépréciation enregistrée en brouillon.',
            'depreciation' => $this->service->detail($reprise),
        ], 201);
    }

    public function pdf(Depreciation $depreciation): Response
    {
        $depreciation = $this->service->detail($depreciation);

        $html = view('pdf.depreciation', [
            'depreciation' => $depreciation,
            'entreprise' => ParametreSociete::query()->first(),
        ])->render();

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->download('depreciation_'.str_replace('/', '-', $depreciation['numero']).'.pdf');
    }

    public function types(): JsonResponse
    {
        return response()->json([
            'types' => TypeDepreciation::query()->orderBy('ordre')->orderBy('libelle')->get(),
        ]);
    }

    public function storeType(TypeDepreciationRequest $request): JsonResponse
    {
        $type = TypeDepreciation::query()->create($request->validated());

        return response()->json([
            'message' => 'Type de dépréciation créé.',
            'type' => $type,
        ], 201);
    }

    public function updateType(TypeDepreciationRequest $request, TypeDepreciation $type): JsonResponse
    {
        $type->update($request->validated());

        return response()->json([
            'message' => 'Type de dépréciation mis à jour.',
            'type' => $type->refresh(),
        ]);
    }

    public function destroyType(TypeDepreciation $type): JsonResponse
    {
        if ($type->depreciations()->exists()) {
            $type->update(['actif' => false]);

            return response()->json([
                'message' => 'Ce type est utilisé par des constats : il a été désactivé au lieu d’être supprimé.',
            ]);
        }

        $type->delete();

        return response()->json(['message' => 'Type de dépréciation supprimé.']);
    }
}
