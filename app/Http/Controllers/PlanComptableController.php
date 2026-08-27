<?php

namespace App\Http\Controllers;

use App\Models\PlanComptable;
use App\Models\CompteStandard;
use Illuminate\Http\Request;

class PlanComptableController extends Controller
{
    /**
     * Récupérer le plan comptable actif
     */
    public function getActif()
    {
        $planComptable = PlanComptable::where('actif', true)->first();

        if (!$planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $planComptable->comptes_count = $planComptable->comptes()->count();

        return response()->json($planComptable);
    }

    /**
     * Récupérer tous les comptes du plan comptable actif
     */
    public function getComptes()
    {
        $planComptable = PlanComptable::where('actif', true)->first();

        if (!$planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $comptes = $planComptable->comptes()
            ->orderBy('numero')
            ->get(['id', 'numero', 'libelle', 'type', 'niveau', 'collectif']);

        return response()->json($comptes);
    }

    /**
     * Récupérer les comptes par type
     */
    public function getComptesParType($type)
    {
        $planComptable = PlanComptable::where('actif', true)->first();

        if (!$planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $comptes = $planComptable->comptes()
            ->where('type', $type)
            ->orderBy('numero')
            ->get(['id', 'numero', 'libelle', 'type', 'niveau', 'collectif']);

        return response()->json($comptes);
    }

    /**
     * Rechercher des comptes
     */
    public function rechercherComptes(Request $request)
    {
        $planComptable = PlanComptable::where('actif', true)->first();

        if (!$planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $query = $planComptable->comptes();

        if ($request->filled('numero')) {
            $query->where('numero', 'like', '%' . $request->numero . '%');
        }

        if ($request->filled('libelle')) {
            $query->where('libelle', 'like', '%' . $request->libelle . '%');
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $comptes = $query->orderBy('numero')->get(['id', 'numero', 'libelle', 'type', 'niveau', 'collectif']);

        return response()->json($comptes);
    }
}
