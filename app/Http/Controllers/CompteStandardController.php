<?php

namespace App\Http\Controllers;

use App\Models\CompteStandard;
use App\Models\PlanComptable;
use Illuminate\Http\Request;

class CompteStandardController extends Controller
{
    /**
     * Afficher la liste des comptes du plan comptable actif
     */
    public function index()
    {
        $planComptable = PlanComptable::where('actif', true)->first();

        if (! $planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $comptes = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
            ->orderBy('numero')
            ->get();

        return response()->json($comptes);
    }

    /**
     * Ajouter un nouveau compte
     */
    public function store(Request $request)
    {
        $request->validate([
            'numero' => 'required|string|max:20',
            'libelle' => 'required|string|max:255',
            'type' => 'required|in:actif,passif,charge,produit,tresorerie',
            'niveau' => 'required|integer|min:1|max:10',
            'parent_numero' => 'nullable|string|max:20',
            'collectif' => 'boolean',
            'obligatoire' => 'boolean',
        ]);

        $planComptable = PlanComptable::where('actif', true)->first();

        if (! $planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        // Vérifier si le numéro de compte existe déjà
        $compteExistant = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
            ->where('numero', $request->numero)
            ->first();

        if ($compteExistant) {
            return response()->json(['error' => 'Ce numéro de compte existe déjà'], 422);
        }

        // Vérifier si le compte parent existe (si spécifié)
        if ($request->parent_numero) {
            $parentExistant = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
                ->where('numero', $request->parent_numero)
                ->first();

            if (! $parentExistant) {
                return response()->json(['error' => 'Le compte parent spécifié n\'existe pas'], 422);
            }
        }

        try {
            $compte = CompteStandard::create([
                'plan_standard_id' => $planComptable->id, 'plan_standard_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id),
                'numero' => $request->numero,
                'libelle' => $request->libelle,
                'type' => $request->type,
                'niveau' => $request->niveau,
                'parent_numero' => $request->parent_numero,
                'collectif' => $request->collectif ?? false,
                'obligatoire' => $request->obligatoire ?? false,
            ]);

            return response()->json([
                'message' => 'Compte ajouté avec succès',
                'compte' => $compte,
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de l\'ajout du compte: '.$e->getMessage()], 500);
        }
    }

    /**
     * Modifier un compte existant
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'numero' => 'required|string|max:20',
            'libelle' => 'required|string|max:255',
            'type' => 'required|in:actif,passif,charge,produit,tresorerie',
            'niveau' => 'required|integer|min:1|max:10',
            'parent_numero' => 'nullable|string|max:20',
            'collectif' => 'boolean',
            'obligatoire' => 'boolean',
        ]);

        $planComptable = PlanComptable::where('actif', true)->first();

        if (! $planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $compte = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
            ->find($id);

        if (! $compte) {
            return response()->json(['error' => 'Compte non trouvé'], 404);
        }

        // Vérifier si le nouveau numéro existe déjà (sauf pour ce compte)
        $compteExistant = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
            ->where('numero', $request->numero)
            ->where('id', '!=', $id)
            ->first();

        if ($compteExistant) {
            return response()->json(['error' => 'Ce numéro de compte existe déjà'], 422);
        }

        // Vérifier si le compte parent existe (si spécifié)
        if ($request->parent_numero) {
            $parentExistant = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
                ->where('numero', $request->parent_numero)
                ->first();

            if (! $parentExistant) {
                return response()->json(['error' => 'Le compte parent spécifié n\'existe pas'], 422);
            }

            // Éviter les références circulaires
            if ($request->parent_numero === $request->numero) {
                return response()->json(['error' => 'Un compte ne peut pas être son propre parent'], 422);
            }
        }

        try {
            $compte->update([
                'numero' => $request->numero,
                'libelle' => $request->libelle,
                'type' => $request->type,
                'niveau' => $request->niveau,
                'parent_numero' => $request->parent_numero,
                'collectif' => $request->collectif ?? false,
                'obligatoire' => $request->obligatoire ?? false,
            ]);

            return response()->json([
                'message' => 'Compte modifié avec succès',
                'compte' => $compte,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la modification du compte: '.$e->getMessage()], 500);
        }
    }

    /**
     * Supprimer un compte
     */
    public function destroy($id)
    {
        $planComptable = PlanComptable::where('actif', true)->first();

        if (! $planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $compte = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
            ->find($id);

        if (! $compte) {
            return response()->json(['error' => 'Compte non trouvé'], 404);
        }

        // Vérifier si le compte a des enfants
        $enfants = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
            ->where('parent_numero', $compte->numero)
            ->count();

        if ($enfants > 0) {
            return response()->json(['error' => 'Impossible de supprimer ce compte car il a des comptes enfants'], 422);
        }

        // Vérifier si le compte est obligatoire
        if ($compte->obligatoire) {
            return response()->json(['error' => 'Impossible de supprimer un compte obligatoire'], 422);
        }

        try {
            $compte->delete();

            return response()->json([
                'message' => 'Compte supprimé avec succès',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la suppression du compte: '.$e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les types de comptes disponibles
     */
    public function getTypes()
    {
        return response()->json([
            'types' => [
                'actif' => 'Actif',
                'passif' => 'Passif',
                'charge' => 'Charge',
                'produit' => 'Produit',
                'tresorerie' => 'Trésorerie',
            ],
        ]);
    }

    /**
     * Obtenir les comptes parents disponibles
     */
    public function getComptesParents()
    {
        $planComptable = PlanComptable::where('actif', true)->first();

        if (! $planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $comptesParents = CompteStandard::where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planComptable->id))
            ->where('collectif', true)
            ->orderBy('numero')
            ->get(['numero', 'libelle']);

        return response()->json($comptesParents);
    }
}
