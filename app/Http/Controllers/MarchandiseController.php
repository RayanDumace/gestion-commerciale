<?php

namespace App\Http\Controllers;

use App\Models\CategorieMarchandise;
use App\Models\Marchandise;
use App\Models\User;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MarchandiseController extends Controller
{
    /**
     * Afficher la liste des marchandises
     */
    public function index()
    {
        $marchandises = Marchandise::with(['categorie', 'responsable'])
            ->orderBy('libelle')
            ->get();

        // Calculer la valeur du stock pour chaque marchandise
        foreach ($marchandises as $marchandise) {
            $marchandise->valeur_stock = $marchandise->calculerValeurStock();
        }

        return response()->json($marchandises);
    }

    /**
     * Afficher une marchandise spécifique
     */
    public function show($id)
    {
        $marchandise = Marchandise::with(['categorie', 'responsable'])
            ->findOrFail($id);

        $marchandise->valeur_stock = $marchandise->calculerValeurStock();
        $marchandise->marge_brute = $marchandise->calculerMargeBrute();

        return response()->json($marchandise);
    }

    /**
     * Créer une nouvelle marchandise
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20|unique:marchandises',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie_id' => 'required_without:categorie_uuid|nullable|exists:categorie_marchandises,id',

            'categorie_uuid' => 'required_without:categorie_id|nullable|exists:categorie_marchandises,uuid',
            'unite_mesure' => 'required|string|max:20',
            'stock_actuel' => 'nullable|numeric|min:0',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'prix_achat_moyen' => 'nullable|numeric|min:0',
            'prix_vente' => 'nullable|numeric|min:0',
            'taux_tva' => 'nullable|numeric|min:0|max:100',
            'fournisseur_principal' => 'nullable|string|max:255',
            'code_fournisseur' => 'nullable|string|max:50',
            'delai_livraison' => 'nullable|integer|min:0',
            'emplacement' => 'nullable|string|max:100',
            'conditions_stockage' => 'nullable|string',
            'compte_comptable' => 'nullable|string|max:20',
            'responsable_id' => 'nullable|exists:users,id',

            'responsable_uuid' => 'nullable|exists:users,uuid',
            'rotation_stocks' => 'nullable|numeric|min:0',
            'consommation_mensuelle' => 'nullable|numeric|min:0',
            'cout_possession' => 'nullable|numeric|min:0',
            'niveau_criticite' => 'required|in:FAIBLE,MOYEN,ELEVE,CRITIQUE',
            'delai_production_jours' => 'required|integer|min:1',
            'cout_production_standard' => 'nullable|numeric|min:0',
            'marge_beneficiaire' => 'required|numeric|min:0|max:100',
            'actif' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $marchandise = Marchandise::create($request->all());

            // Charger les relations pour la réponse
            $marchandise->load(['categorie', 'responsable']);
            $marchandise->valeur_stock = $marchandise->calculerValeurStock();

            // Synchroniser automatiquement vers la table articles
            $syncService = new \App\Services\ArticleSyncService;
            $syncService->syncMarchandise($marchandise);

            DB::commit();

            return response()->json($marchandise, 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la création de la marchandise',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mettre à jour une marchandise
     */
    public function update(Request $request, $id)
    {
        $marchandise = Marchandise::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20|unique:marchandises,code,'.$id,
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie_id' => 'required_without:categorie_uuid|nullable|exists:categorie_marchandises,id',

            'categorie_uuid' => 'required_without:categorie_id|nullable|exists:categorie_marchandises,uuid',
            'unite_mesure' => 'required|string|max:20',
            'stock_actuel' => 'nullable|numeric|min:0',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'prix_achat_moyen' => 'nullable|numeric|min:0',
            'prix_vente' => 'nullable|numeric|min:0',
            'taux_tva' => 'nullable|numeric|min:0|max:100',
            'fournisseur_principal' => 'nullable|string|max:255',
            'code_fournisseur' => 'nullable|string|max:50',
            'delai_livraison' => 'nullable|integer|min:0',
            'emplacement' => 'nullable|string|max:100',
            'conditions_stockage' => 'nullable|string',
            'compte_comptable' => 'nullable|string|max:20',
            'responsable_id' => 'nullable|exists:users,id',

            'responsable_uuid' => 'nullable|exists:users,uuid',
            'rotation_stocks' => 'nullable|numeric|min:0',
            'consommation_mensuelle' => 'nullable|numeric|min:0',
            'cout_possession' => 'nullable|numeric|min:0',
            'niveau_criticite' => 'required|in:FAIBLE,MOYEN,ELEVE,CRITIQUE',
            'delai_production_jours' => 'required|integer|min:1',
            'cout_production_standard' => 'nullable|numeric|min:0',
            'marge_beneficiaire' => 'required|numeric|min:0|max:100',
            'actif' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $marchandise->update($request->all());

            // Charger les relations pour la réponse
            $marchandise->load(['categorie', 'responsable']);
            $marchandise->valeur_stock = $marchandise->calculerValeurStock();

            // Synchroniser automatiquement vers la table articles
            $syncService = new \App\Services\ArticleSyncService;
            $syncService->syncMarchandise($marchandise);

            DB::commit();

            return response()->json($marchandise);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la mise à jour de la marchandise',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer une marchandise
     */
    public function destroy($id)
    {
        $marchandise = Marchandise::findOrFail($id);
        $marchandise->delete();

        return response()->json(['message' => 'Marchandise supprimée avec succès']);
    }

    /**
     * Générer un code unique pour une nouvelle marchandise
     */
    public function genererCode()
    {
        $annee = date('Y');
        $prefixe = 'M'.$annee; // M pour Marchandise

        // Trouver le dernier numéro séquentiel pour cette année
        $derniereMarchandise = Marchandise::where('code', 'like', $prefixe.'%')
            ->orderBy('code', 'desc')
            ->first();

        if ($derniereMarchandise) {
            $dernierNumero = intval(substr($derniereMarchandise->code, -4));
            $nouveauNumero = $dernierNumero + 1;
        } else {
            $nouveauNumero = 1;
        }

        // Formater le numéro sur 4 chiffres
        $code = $prefixe.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);

        return response()->json(['code' => $code]);
    }

    /**
     * Obtenir les catégories disponibles
     */
    public function getCategories()
    {
        $categories = CategorieMarchandise::where('actif', true)
            ->orderBy('libelle')
            ->get(['id', 'libelle', 'code']);

        return response()->json($categories);
    }

    /**
     * Obtenir les utilisateurs pour les filtres
     */
    public function getUtilisateurs()
    {
        $utilisateurs = User::select('id', 'name')->orderBy('name')->get();

        return response()->json($utilisateurs);
    }

    /**
     * Obtenir les statistiques des marchandises
     */
    public function getStatistiques()
    {
        $colonneCategorie = UuidForeignKeyResolver::columnFor('marchandises', 'categorie_uuid');

        $stats = [
            'total' => Marchandise::count(),
            'actives' => Marchandise::where('actif', true)->count(),
            'inactives' => Marchandise::where('actif', false)->count(),
            'en_rupture' => Marchandise::enRupture()->count(),
            'sous_seuil' => Marchandise::where('stock_actuel', '<=', 'seuil_alerte')->count(),
            'valeur_stock_total' => Marchandise::sum(DB::raw('stock_actuel * prix_achat_moyen')),
            'par_criticite' => Marchandise::selectRaw('niveau_criticite, count(*) as count')
                ->groupBy('niveau_criticite')
                ->get(),
            'par_categorie' => Marchandise::selectRaw($colonneCategorie.', count(*) as count')
                ->with('categorie:id,libelle')
                ->groupBy($colonneCategorie)
                ->get(),
        ];

        return response()->json($stats);
    }

    /**
     * Rechercher des marchandises
     */
    public function rechercher(Request $request)
    {
        $query = $request->get('q', '');
        $marchandises = Marchandise::where('libelle', 'like', "%{$query}%")
            ->orWhere('code', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->with(['categorie', 'responsable'])
            ->orderBy('libelle')
            ->get();

        // Calculer la valeur du stock
        foreach ($marchandises as $marchandise) {
            $marchandise->valeur_stock = $marchandise->calculerValeurStock();
        }

        return response()->json($marchandises);
    }

    /**
     * Exporter les marchandises
     */
    public function export($format)
    {
        $marchandises = Marchandise::with(['categorie', 'responsable'])
            ->orderBy('libelle')
            ->get();

        switch ($format) {
            case 'csv':
                return $this->exportCsv($marchandises);
            case 'pdf':
                return $this->exportPdf($marchandises);
            default:
                return response()->json(['error' => 'Format non supporté'], 400);
        }
    }

    private function exportCsv($marchandises)
    {
        $filename = 'marchandises_'.date('Y-m-d_H-i-s').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($marchandises) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Code',
                'Libellé',
                'Description',
                'Catégorie',
                'Unité',
                'Stock actuel',
                'Seuil alerte',
                'Prix achat',
                'Prix vente',
                'TVA',
                'Fournisseur',
                'Emplacement',
                'Criticité',
                'Statut',
            ]);

            foreach ($marchandises as $marchandise) {
                fputcsv($file, [
                    $marchandise->code,
                    $marchandise->libelle,
                    $marchandise->description,
                    $marchandise->categorie ? $marchandise->categorie->libelle : '',
                    $marchandise->unite_mesure,
                    $marchandise->stock_actuel,
                    $marchandise->seuil_alerte,
                    $marchandise->prix_achat_moyen,
                    $marchandise->prix_vente,
                    $marchandise->taux_tva,
                    $marchandise->fournisseur_principal,
                    $marchandise->emplacement,
                    $marchandise->niveau_criticite,
                    $marchandise->actif ? 'Actif' : 'Inactif',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportPdf($marchandises)
    {
        // Placeholder pour l'export PDF
        return response()->json(['message' => 'Export PDF à implémenter']);
    }
}
