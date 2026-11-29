<?php

namespace App\Http\Controllers;

use App\Models\TauxTva;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TauxTvaController extends Controller
{
    public function index()
    {
        $tauxTvas = TauxTva::with(['createdBy', 'updatedBy'])
            ->orderBy('code')
            ->get();

        // Ajouter les accesseurs calculés
        $tauxTvas->each(function ($taux) {
            $taux->type_tva_label = $taux->type_tva_label;
            $taux->type_tva_class = $taux->type_tva_class;
            $taux->statut = $taux->statut;
            $taux->statut_class = $taux->statut_class;
        });

        return response()->json($tauxTvas);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:taux_tvas,code',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'taux_tva' => 'required|numeric|min:0|max:100',
            'type_tva' => 'required|in:standard,reduit,super_reduit,zero,exonere',
            'actif' => 'boolean',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'compte_comptable' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
        ]);

        // Ajouter l'utilisateur créateur
        $validated['created_by'] = Auth::id();

        $tauxTva = TauxTva::create($validated);
        $tauxTva->load(['createdBy']);

        // Ajouter les accesseurs calculés
        $tauxTva->type_tva_label = $tauxTva->type_tva_label;
        $tauxTva->type_tva_class = $tauxTva->type_tva_class;
        $tauxTva->statut = $tauxTva->statut;
        $tauxTva->statut_class = $tauxTva->statut_class;

        return response()->json($tauxTva, 201);
    }

    public function show(TauxTva $taux)
    {
        $taux->load(['createdBy', 'updatedBy']);

        // Ajouter les accesseurs calculés
        $taux->type_tva_label = $taux->type_tva_label;
        $taux->type_tva_class = $taux->type_tva_class;
        $taux->statut = $taux->statut;
        $taux->statut_class = $taux->statut_class;

        return response()->json($taux);
    }

    public function update(Request $request, TauxTva $taux)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:taux_tvas,code,'.$taux->id,
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'taux_tva' => 'required|numeric|min:0|max:100',
            'type_tva' => 'required|in:standard,reduit,super_reduit,zero,exonere',
            'actif' => 'boolean',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'compte_comptable' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
        ]);

        // Ajouter l'utilisateur modificateur
        $validated['updated_by'] = Auth::id();

        $taux->update($validated);
        $taux->load(['createdBy', 'updatedBy']);

        // Ajouter les accesseurs calculés
        $taux->type_tva_label = $taux->type_tva_label;
        $taux->type_tva_class = $taux->type_tva_class;
        $taux->statut = $taux->statut;
        $taux->statut_class = $taux->statut_class;

        return response()->json($taux);
    }

    public function destroy(TauxTva $taux)
    {
        // Les clients sont la seule table à référencer un taux de TVA.
        $usageQuery = \App\Models\Client::query();

        if (UuidForeignKeyResolver::hasColumn('clients', 'taux_tva_uuid')) {
            $usageQuery->where('taux_tva_uuid', UuidForeignKeyResolver::routeIdentifier($taux));
        } elseif (UuidForeignKeyResolver::hasColumn('clients', 'taux_tva_id')) {
            $usageQuery->where('taux_tva_id', $taux->id);
        } else {
            $usageQuery->whereRaw('1 = 0');
        }

        $clientsCount = $usageQuery->count();

        if ($clientsCount > 0) {
            return response()->json([
                'error' => 'Impossible de supprimer ce taux de TVA car il est utilisé par '.$clientsCount.' client(s)',
            ], 400);
        }

        $taux->delete();

        return response()->noContent();
    }

    /**
     * Génère automatiquement le code de taux de TVA
     */
    public function genererCode(Request $request)
    {
        $typeTva = $request->input('type_tva', 'standard');

        // Préfixes par type de TVA
        $prefixes = [
            'standard' => 'TVA-STD',
            'reduit' => 'TVA-RED',
            'super_reduit' => 'TVA-SUP',
            'zero' => 'TVA-ZER',
            'exonere' => 'TVA-EXO',
        ];

        $prefixe = $prefixes[$typeTva] ?? 'TVA-STD';

        // Trouver le dernier numéro pour ce type
        $dernierTaux = TauxTva::where('code', 'LIKE', $prefixe.'%')
            ->orderBy('code', 'desc')
            ->first();

        $prochainNumero = 1;
        if ($dernierTaux) {
            // Extraire le numéro du code existant
            if (preg_match('/'.preg_quote($prefixe, '/').'(\d+)$/', $dernierTaux->code, $matches)) {
                $prochainNumero = (int) $matches[1] + 1;
            }
        }

        $nouveauCode = $prefixe.str_pad($prochainNumero, 2, '0', STR_PAD_LEFT);

        return response()->json([
            'code' => $nouveauCode,
        ]);
    }

    /**
     * Liste des taux de TVA actifs et valides
     */
    public function getTauxActifs()
    {
        $tauxActifs = TauxTva::actifs()
            ->valides()
            ->orderBy('taux_tva')
            ->get(['id', 'code', 'libelle', 'taux_tva', 'type_tva']);

        // Ajouter les accesseurs calculés
        $tauxActifs->each(function ($taux) {
            $taux->type_tva_label = $taux->type_tva_label;
            $taux->type_tva_class = $taux->type_tva_class;
        });

        return response()->json($tauxActifs);
    }

    /**
     * Statistiques des taux de TVA
     */
    public function getStatistiques()
    {
        $stats = [
            'total' => TauxTva::count(),
            'actifs' => TauxTva::actifs()->count(),
            'inactifs' => TauxTva::where('actif', false)->count(),
            'expires' => TauxTva::where('date_fin', '<', now()->toDateString())->count(),
            'par_type' => TauxTva::selectRaw('type_tva, count(*) as total')
                ->groupBy('type_tva')
                ->get(),
        ];

        return response()->json($stats);
    }
}
