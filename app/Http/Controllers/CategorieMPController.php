<?php

namespace App\Http\Controllers;

use App\Models\CategorieMP;
use App\Models\User;
use App\Services\CategorieSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CategorieMPController extends Controller
{
    /**
     * Afficher la liste des catégories MP
     */
    public function index(): JsonResponse
    {
        $categories = CategorieMP::with([
            'categorieParente:id,libelle',
            'responsable:id,name',
            'createdBy:id,name',
            'updatedBy:id,name',
        ])
            ->withCount([
                'matieresPremieres',
                'matieresPremieres as matieres_premieres_actives_count' => function ($query) {
                    $query->where('actif', true);
                },
                'sousCategories',
            ])
            ->orderBy('libelle')
            ->get();

        return response()->json($categories);
    }

    /**
     * Afficher une catégorie MP spécifique
     */
    public function show(CategorieMP $categorieMP): JsonResponse
    {
        $categorieMP->load([
            'matieresPremieres' => function ($query) {
                $query->orderBy('nom');
            },
            'categorieParente',
            'sousCategories',
            'responsable',
            'createdBy',
            'updatedBy',
        ]);

        return response()->json($categorieMP);
    }

    /**
     * Créer une nouvelle catégorie MP
     */
    public function store(Request $request): JsonResponse
    {
        $regles = CategorieMP::getReglesValidation();
        $data = $request->validate($regles);

        // Ajouter les informations d'audit
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        // Nettoyer les données
        $data = $this->nettoyerDonnees($data);

        try {
            DB::beginTransaction();

            $categorieMP = CategorieMP::create($data);

            // Synchroniser avec la table categorie_articles
            $syncService = new CategorieSyncService;
            $syncService->syncCategorieMP($categorieMP);

            // Charger les relations pour la réponse
            $categorieMP->load([
                'categorieParente:id,libelle',
                'responsable:id,name',
                'createdBy:id,name',
            ]);

            DB::commit();

            return response()->json($categorieMP, 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la création de la catégorie',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mettre à jour une catégorie MP
     */
    public function update(Request $request, CategorieMP $categorieMP): JsonResponse
    {
        $regles = CategorieMP::getReglesValidation($categorieMP->id);
        $data = $request->validate($regles);

        // Ajouter les informations d'audit
        $data['updated_by'] = Auth::id();

        // Nettoyer les données
        $data = $this->nettoyerDonnees($data);

        // Vérifier qu'on ne crée pas de boucle dans la hiérarchie
        if (isset($data['categorie_parente_id']) && $data['categorie_parente_id']) {
            if (! $this->peutEtreParente($categorieMP, $data['categorie_parente_id'])) {
                return response()->json([
                    'message' => 'Impossible de définir cette catégorie comme parente (boucle hiérarchique)',
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            $categorieMP->update($data);

            // Synchroniser avec la table categorie_articles
            $syncService = new CategorieSyncService;
            $syncService->syncCategorieMP($categorieMP);

            // Charger les relations pour la réponse
            $categorieMP->load([
                'categorieParente:id,libelle',
                'responsable:id,name',
                'updatedBy:id,name',
            ]);

            DB::commit();

            return response()->json($categorieMP);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la mise à jour de la catégorie',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer une catégorie MP
     */
    public function destroy(CategorieMP $categorieMP): JsonResponse
    {
        // Vérifier s'il y a des matières premières liées
        if ($categorieMP->matieresPremieres()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer cette catégorie car elle contient des matières premières',
            ], 422);
        }

        // Vérifier s'il y a des sous-catégories
        if ($categorieMP->sousCategories()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer cette catégorie car elle contient des sous-catégories',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $categorieMP->delete();

            DB::commit();

            return response()->json(null, 204);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la suppression de la catégorie',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtenir les catégories parentes disponibles
     */
    public function getCategoriesParentes(): JsonResponse
    {
        $categories = CategorieMP::actives()
            ->select('id', 'libelle', 'code')
            ->orderBy('libelle')
            ->get();

        return response()->json($categories);
    }

    /**
     * Obtenir les utilisateurs pour les responsables
     */
    public function getUtilisateurs(): JsonResponse
    {
        $utilisateurs = User::select('id', 'name', 'email')
            ->where('actif', true)
            ->orderBy('name')
            ->get();

        return response()->json($utilisateurs);
    }

    /**
     * Générer un code unique pour une nouvelle catégorie
     */
    public function genererCode(): JsonResponse
    {
        $prefixe = 'MP';
        $annee = date('Y');
        $code = null;
        $tentatives = 0;
        $maxTentatives = 10;

        do {
            $tentatives++;

            // Chercher le dernier code de l'année en cours
            $dernierCode = CategorieMP::where('code', 'like', $prefixe.$annee.'%')
                ->orderBy('code', 'desc')
                ->first();

            if ($dernierCode) {
                // Extraire le numéro du dernier code (4 chiffres après l'année)
                $partieNumerique = substr($dernierCode->code, strlen($prefixe.$annee));
                $dernierNumero = (int) $partieNumerique;
                $nouveauNumero = $dernierNumero + 1;
            } else {
                $nouveauNumero = 1;
            }

            // Vérifier que le nouveau numéro ne dépasse pas 9999 (pour respecter la limite de 10 caractères)
            if ($nouveauNumero > 9999) {
                // Si on dépasse 9999, on recommence à 1 avec un suffixe différent
                $nouveauNumero = 1;
                $suffixe = 'A';
                $code = $prefixe.$annee.str_pad($nouveauNumero, 3, '0', STR_PAD_LEFT).$suffixe;
            } else {
                // Formater le code : MP + année + numéro sur 4 chiffres
                $code = $prefixe.$annee.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);
            }

            // Vérifier si le code existe déjà (double vérification)
            $existe = CategorieMP::where('code', $code)->exists();
        } while ($existe && $tentatives < $maxTentatives);

        // Si on n'arrive pas à générer un code séquentiel, utiliser un timestamp
        if ($tentatives >= $maxTentatives) {
            $timestamp = time();
            $random = rand(100, 999);
            $code = $prefixe.$annee.substr($timestamp, -3).$random;

            // Vérifier à nouveau l'unicité
            while (CategorieMP::where('code', $code)->exists()) {
                $random = rand(100, 999);
                $code = $prefixe.$annee.substr($timestamp, -3).$random;
            }
        }

        return response()->json([
            'code' => $code,
            'format' => 'MP'.$annee.'XXXX (où XXXX est un numéro séquentiel, max 9999)',
        ]);
    }

    /**
     * Générer le prochain numéro de compte comptable
     */
    public function prochainCompteComptable(): JsonResponse
    {
        $prefixe = '601'; // Compte d'achats de matières premières
        $compte = null;
        $tentatives = 0;
        $maxTentatives = 10;

        do {
            $tentatives++;

            // Chercher le dernier compte avec le préfixe 601
            $dernierCompte = CategorieMP::where('compte_comptable', 'like', $prefixe.'%')
                ->orderBy('compte_comptable', 'desc')
                ->first();

            if ($dernierCompte) {
                // Extraire le numéro du dernier compte (3 chiffres après 601)
                $partieNumerique = substr($dernierCompte->compte_comptable, strlen($prefixe));
                $dernierNumero = (int) $partieNumerique;
                $nouveauNumero = $dernierNumero + 1;
            } else {
                $nouveauNumero = 1;
            }

            // Formater le compte : 601 + numéro sur 3 chiffres
            $compte = $prefixe.str_pad($nouveauNumero, 3, '0', STR_PAD_LEFT);

            // Vérifier si le compte existe déjà
            $existe = CategorieMP::where('compte_comptable', $compte)->exists();
        } while ($existe && $tentatives < $maxTentatives);

        // Si on n'arrive pas à générer un compte séquentiel, utiliser un timestamp
        if ($tentatives >= $maxTentatives) {
            $timestamp = time();
            $random = rand(1, 999);
            $compte = $prefixe.str_pad($random, 3, '0', STR_PAD_LEFT);

            // Vérifier à nouveau l'unicité
            while (CategorieMP::where('compte_comptable', $compte)->exists()) {
                $random = rand(1, 999);
                $compte = $prefixe.str_pad($random, 3, '0', STR_PAD_LEFT);
            }
        }

        return response()->json([
            'compte_comptable' => $compte,
            'format' => '601XXX (où XXX est un numéro séquentiel)',
        ]);
    }

    /**
     * Obtenir les statistiques des catégories
     */
    public function getStatistiques(): JsonResponse
    {
        $stats = [
            'total' => CategorieMP::count(),
            'actives' => CategorieMP::actives()->count(),
            'inactives' => CategorieMP::where('actif', false)->count(),
            'categories_racines' => CategorieMP::categoriesRacines()->count(),
            'avec_matieres_premieres' => CategorieMP::has('matieresPremieres')->count(),
            'sans_matieres_premieres' => CategorieMP::doesntHave('matieres_premieres')->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Rechercher des catégories
     */
    public function rechercher(Request $request): JsonResponse
    {
        if ($request->filled('responsable_uuid') && ! $request->filled('responsable_id')) {
            $request->merge(['responsable_id' => \App\Services\UuidForeignKeyResolver::value($request, 'responsable', 'users')]);
        }
        $query = CategorieMP::with([
            'categorieParente:id,libelle',
            'responsable:id,name',
        ])
            ->withCount('matieresPremieres');

        // Filtres
        if ($request->has('recherche') && $request->recherche) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('code', 'like', "%$recherche%")
                    ->orWhere('libelle', 'like', "%$recherche%")
                    ->orWhere('description', 'like', "%$recherche%")
                    ->orWhere('compte_comptable', 'like', "%$recherche%");
            });
        }

        if ($request->has('statut') && $request->statut) {
            $query->where('actif', $request->statut === 'actif');
        }

        if ($request->has('responsable_id') && $request->responsable_id) {
            $query->where('responsable_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('users', $request->responsable_id));
        }

        if ($request->has('categorie_parente_id') && $request->categorie_parente_id) {
            $query->where('categorie_parente_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', $request->categorie_parente_id));
        }

        $categories = $query->orderBy('libelle')->get();

        return response()->json($categories);
    }

    /**
     * Exporter les catégories MP
     */
    public function export($format): JsonResponse
    {
        $categories = CategorieMP::with([
            'categorieParente:id,libelle',
            'responsable:id,name',
        ])
            ->withCount('matieresPremieres')
            ->orderBy('libelle')
            ->get();

        // Pour l'instant, retourner un message placeholder
        return response()->json([
            'message' => 'Export '.strtoupper($format).' des catégories MP - Fonctionnalité à implémenter',
            'data' => $categories,
        ]);
    }

    /**
     * Nettoyer les données avant sauvegarde
     */
    private function nettoyerDonnees(array $data): array
    {
        // Convertir les valeurs vides en null
        $champsNullables = [
            'categorie_parente_id',
            'responsable_id',
            'seuil_alerte',
            'conditions_stockage',
            'tags',
            'notes_internes',
        ];

        foreach ($champsNullables as $champ) {
            if (isset($data[$champ]) && empty($data[$champ])) {
                $data[$champ] = null;
            }
        }

        // Nettoyer les tags
        if (isset($data['tags']) && $data['tags']) {
            $tags = array_map('trim', explode(',', $data['tags']));
            $tags = array_filter($tags);
            $data['tags'] = implode(',', $tags);
        }

        return $data;
    }

    /**
     * Vérifier si une catégorie peut être parente (éviter les boucles)
     */
    private function peutEtreParente(CategorieMP $categorie, $parentId): bool
    {
        if ($categorie->id == $parentId) {
            return false; // Une catégorie ne peut pas être sa propre parente
        }

        // Vérifier récursivement dans la hiérarchie
        $parent = CategorieMP::find($parentId);
        if (! $parent) {
            return true;
        }

        // Vérifier si la catégorie actuelle est dans les descendants du parent potentiel
        $descendants = $this->getDescendants($parent);

        return ! in_array($categorie->id, $descendants);
    }

    /**
     * Obtenir tous les descendants d'une catégorie
     */
    private function getDescendants(CategorieMP $categorie): array
    {
        $descendants = [];
        $sousCategories = $categorie->sousCategories;

        foreach ($sousCategories as $sousCategorie) {
            $descendants[] = $sousCategorie->id;
            $descendants = array_merge($descendants, $this->getDescendants($sousCategorie));
        }

        return $descendants;
    }
}
