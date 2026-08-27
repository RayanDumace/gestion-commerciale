<?php

namespace App\Http\Controllers;

use App\Models\TypeElementCompte;
use Illuminate\Http\Request;

class TypeElementCompteController extends Controller
{
    /**
     * Affiche la liste des types d'éléments
     */
    public function index()
    {
        $typesElements = TypeElementCompte::all();
        return response()->json($typesElements);
    }

    /**
     * Met à jour un type d'élément
     */
    public function update(Request $request, TypeElementCompte $typeElement)
    {
        $data = $request->validate([
            'compte_defaut' => 'required|string',
            'compte_libelle' => 'required|string',
            'actif' => 'boolean'
        ]);

        $typeElement->update($data);

        // Si le type d'élément devient inactif, mettre à jour les catégories correspondantes
        if (isset($data['actif']) && !$data['actif']) {
            \App\Models\CategorieArticle::where('type_element', $typeElement->type_element)
                ->update(['actif' => false]);
        }
        // Si le type d'élément redevient actif, réactiver les catégories correspondantes
        elseif (isset($data['actif']) && $data['actif']) {
            \App\Models\CategorieArticle::where('type_element', $typeElement->type_element)
                ->update(['actif' => true]);
        }

        return response()->json([
            'message' => 'Type d\'élément mis à jour avec succès',
            'type_element' => $typeElement
        ]);
    }

    /**
     * Met à jour tous les comptes en fonction du plan comptable
     */
    public function synchroniserComptes(Request $request)
    {
        $comptes = $request->validate([
            'matiere_premiere' => 'required|string',
            'marchandise' => 'required|string',
            'produit_fini' => 'required|string',
            'emballage' => 'required|string'
        ]);

        foreach ($comptes as $type => $compte) {
            $typeElement = TypeElementCompte::where('type_element', $type)->first();
            if ($typeElement) {
                $typeElement->update([
                    'compte_defaut' => $compte,
                    'compte_libelle' => $compte . ' - ' . $typeElement->libelle
                ]);
            }
        }

        return response()->json([
            'message' => 'Comptes synchronisés avec succès'
        ]);
    }

    /**
     * Récupère les comptes actuels pour l'interface
     */
    public function getComptesActuels()
    {
        $comptes = TypeElementCompte::where('actif', true)
            ->pluck('compte_defaut', 'type_element')
            ->toArray();

        return response()->json($comptes);
    }

    /**
     * Met à jour toutes les catégories existantes avec les nouveaux comptes
     */
    public function mettreAJourCategories(Request $request)
    {
        try {
            $categories = \App\Models\CategorieArticle::whereNotNull('type_element')->get();
            $typesElements = TypeElementCompte::where('actif', true)->get();

            $comptesParType = $typesElements->pluck('compte_defaut', 'type_element')->toArray();

            $updatedCount = 0;

            foreach ($categories as $categorie) {
                if (isset($comptesParType[$categorie->type_element])) {
                    $categorie->update([
                        'compte_comptable' => $comptesParType[$categorie->type_element]
                    ]);
                    $updatedCount++;
                }
            }

            return response()->json([
                'message' => "{$updatedCount} catégories mises à jour avec succès",
                'updated_count' => $updatedCount
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la mise à jour des catégories: ' . $e->getMessage()
            ], 500);
        }
    }
}
