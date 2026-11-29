<?php

namespace App\Http\Controllers;

use App\Models\CategorieMarchandise;
use App\Services\CategorieSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CategorieMarchandiseController extends Controller
{
    /**
     * Afficher la liste des catégories de marchandises
     */
    public function index()
    {
        $categories = CategorieMarchandise::with('categorieParente')
            ->orderBy('libelle')
            ->get();

        return response()->json($categories);
    }

    /**
     * Afficher une catégorie spécifique
     */
    public function show($id)
    {
        $categorie = CategorieMarchandise::with(['categorieParente', 'categoriesEnfants'])
            ->findOrFail($id);

        return response()->json($categorie);
    }

    /**
     * Créer une nouvelle catégorie
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:10|unique:categorie_marchandises',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie_parente_id' => 'nullable|exists:categorie_marchandises,id',

            'categorie_parente_uuid' => 'nullable|exists:categorie_marchandises,uuid',
            'unite_mesure' => 'required|string|max:20',
            'taux_tva' => 'required|numeric|min:0|max:100',
            'compte_comptable' => 'nullable|string|max:20',
            'type_produit' => 'required|in:PRODUIT_FINI,PRODUIT_SEMI_FINI,SOUS_TRAITANCE',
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

            $categorie = CategorieMarchandise::create($request->all());

            // Synchroniser avec la table categorie_articles
            $syncService = new CategorieSyncService;
            $syncService->syncCategorieMarchandise($categorie);

            DB::commit();

            return response()->json($categorie, 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la création de la catégorie',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mettre à jour une catégorie
     */
    public function update(Request $request, $id)
    {
        $categorie = CategorieMarchandise::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:10|unique:categorie_marchandises,code,'.$id,
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie_parente_id' => [
                'nullable',
                'exists:categorie_marchandises,id',
                function ($attribute, $value, $fail) use ($id) {
                    if ($value == $id) {
                        $fail('Une catégorie ne peut pas être sa propre parente.');
                    }
                },
            ],
            'categorie_parente_uuid' => [
                'nullable',
                'exists:categorie_marchandises,uuid',
            ],
            'unite_mesure' => 'required|string|max:20',
            'taux_tva' => 'required|numeric|min:0|max:100',
            'compte_comptable' => 'nullable|string|max:20',
            'type_produit' => 'required|in:PRODUIT_FINI,PRODUIT_SEMI_FINI,SOUS_TRAITANCE',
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

            $categorie->update($request->all());

            // Synchroniser avec la table categorie_articles
            $syncService = new CategorieSyncService;
            $syncService->syncCategorieMarchandise($categorie);

            DB::commit();

            return response()->json($categorie);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la mise à jour de la catégorie',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer une catégorie
     */
    public function destroy($id)
    {
        $categorie = CategorieMarchandise::findOrFail($id);

        // Vérifier si la catégorie a des enfants
        if ($categorie->aDesEnfants()) {
            return response()->json([
                'message' => 'Impossible de supprimer cette catégorie car elle contient des sous-catégories.',
            ], 422);
        }

        // Vérifier si la catégorie a des marchandises
        if ($categorie->aDesMarchandises()) {
            return response()->json([
                'message' => 'Impossible de supprimer cette catégorie car elle contient des marchandises.',
            ], 422);
        }

        $categorie->delete();

        return response()->json(['message' => 'Catégorie supprimée avec succès']);
    }

    /**
     * Générer un code unique pour une nouvelle catégorie
     */
    public function genererCode()
    {
        $annee = date('Y');
        $prefixe = 'MC'.$annee; // MC pour Marchandise Catégorie

        // Trouver le dernier numéro séquentiel pour cette année
        $derniereCategorie = CategorieMarchandise::where('code', 'like', $prefixe.'%')
            ->orderBy('code', 'desc')
            ->first();

        if ($derniereCategorie) {
            $dernierNumero = intval(substr($derniereCategorie->code, -4));
            $nouveauNumero = $dernierNumero + 1;
        } else {
            $nouveauNumero = 1;
        }

        // Formater le numéro sur 4 chiffres
        $code = $prefixe.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);

        // Si le code dépasse 10 caractères, ajouter un suffixe alphabétique
        if (strlen($code) > 10) {
            $suffixe = 'A';
            $code = substr($code, 0, 9).$suffixe;
        }

        return response()->json(['code' => $code]);
    }

    /**
     * Générer le prochain compte comptable
     */
    public function prochainCompteComptable()
    {
        // Trouver le dernier compte comptable utilisé
        $dernierCompte = CategorieMarchandise::whereNotNull('compte_comptable')
            ->where('compte_comptable', 'like', '701%')
            ->orderBy('compte_comptable', 'desc')
            ->first();

        if ($dernierCompte) {
            $dernierNumero = intval(substr($dernierCompte->compte_comptable, 3));
            $nouveauNumero = $dernierNumero + 1;
        } else {
            $nouveauNumero = 1;
        }

        $compte = '701'.str_pad($nouveauNumero, 3, '0', STR_PAD_LEFT);

        return response()->json(['compte_comptable' => $compte]);
    }

    /**
     * Obtenir les catégories parentes disponibles
     */
    public function categoriesParentes()
    {
        $categories = CategorieMarchandise::where('actif', true)
            ->orderBy('libelle')
            ->get(['id', 'libelle', 'code']);

        return response()->json($categories);
    }

    /**
     * Activer/Désactiver une catégorie
     */
    public function toggleActif($id)
    {
        $categorie = CategorieMarchandise::findOrFail($id);
        $categorie->actif = ! $categorie->actif;
        $categorie->save();

        return response()->json([
            'message' => $categorie->actif ? 'Catégorie activée' : 'Catégorie désactivée',
            'actif' => $categorie->actif,
        ]);
    }

    /**
     * Obtenir les statistiques des catégories
     */
    public function getStatistiques()
    {
        $stats = [
            'total' => CategorieMarchandise::count(),
            'actives' => CategorieMarchandise::where('actif', true)->count(),
            'inactives' => CategorieMarchandise::where('actif', false)->count(),
            'par_type' => CategorieMarchandise::selectRaw('type_produit, count(*) as count')
                ->groupBy('type_produit')
                ->get(),
            'par_criticite' => CategorieMarchandise::selectRaw('niveau_criticite, count(*) as count')
                ->groupBy('niveau_criticite')
                ->get(),
        ];

        return response()->json($stats);
    }

    /**
     * Rechercher des catégories
     */
    public function rechercher(Request $request)
    {
        $query = $request->get('q', '');
        $categories = CategorieMarchandise::where('libelle', 'like', "%{$query}%")
            ->orWhere('code', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->with('categorieParente')
            ->orderBy('libelle')
            ->get();

        return response()->json($categories);
    }

    /**
     * Obtenir les utilisateurs pour les filtres
     */
    public function getUtilisateurs()
    {
        $utilisateurs = \App\Models\User::select('id', 'name')->orderBy('name')->get();

        return response()->json($utilisateurs);
    }

    /**
     * Exporter les catégories
     */
    public function export($format)
    {
        $categories = CategorieMarchandise::with('categorieParente')->orderBy('libelle')->get();

        switch ($format) {
            case 'csv':
                return $this->exportCsv($categories);
            case 'pdf':
                return $this->exportPdf($categories);
            default:
                return response()->json(['error' => 'Format non supporté'], 400);
        }
    }

    private function exportCsv($categories)
    {
        $filename = 'categories_marchandises_'.date('Y-m-d_H-i-s').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($categories) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Code', 'Libellé', 'Description', 'Catégorie parente', 'Type', 'Criticité', 'Délai', 'TVA', 'Statut']);

            foreach ($categories as $categorie) {
                fputcsv($file, [
                    $categorie->code,
                    $categorie->libelle,
                    $categorie->description,
                    $categorie->categorieParente ? $categorie->categorieParente->libelle : '',
                    $categorie->type_produit,
                    $categorie->niveau_criticite,
                    $categorie->delai_production_jours,
                    $categorie->taux_tva,
                    $categorie->actif ? 'Actif' : 'Inactif',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportPdf($categories)
    {
        // Placeholder pour l'export PDF
        return response()->json(['message' => 'Export PDF à implémenter']);
    }
}
