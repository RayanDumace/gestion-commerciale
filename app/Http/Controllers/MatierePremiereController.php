<?php

namespace App\Http\Controllers;

use App\Models\MatierePremiere;
use App\Traits\FormatsDatesSafely;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MatierePremiereController extends Controller
{
    use FormatsDatesSafely;

    /**
     * Afficher la liste des matières premières
     */
    public function index(): JsonResponse
    {
        try {
            $matieresPremieres = MatierePremiere::with(['categorie', 'responsable'])
                ->orderBy('nom')
                ->get();

            $controller = $this;
            $formatted = $matieresPremieres->map(function ($mp) use ($controller) {
                // Calculer la valeur du stock basée sur le stock_actuel en DB
                $stock_actuel = $mp->attributes['stock_actuel'] ?? 0;
                $valeur_stock = $stock_actuel * $mp->prix_achat_moyen;

                $attributes = $mp->getAttributes();
                $data = $mp->toArray();
                $data['valeur_stock'] = $valeur_stock;

                // Formater les dates de manière sécurisée
                if (isset($attributes['created_at'])) {
                    $data['created_at'] = $controller->formatDateSafely($attributes['created_at']);
                }
                if (isset($attributes['updated_at'])) {
                    $data['updated_at'] = $controller->formatDateSafely($attributes['updated_at']);
                }

                return $data;
            });

            return response()->json($formatted);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement des matières premières', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des matières premières'], 500);
        }
    }

    /**
     * Afficher une matière première spécifique
     */
    public function show(MatierePremiere $matierePremiere): JsonResponse
    {
        try {
            $matierePremiere->load(['categorie', 'responsable']);
            // Utiliser directement le champ stock_actuel de la base de données
            $stock_actuel = $matierePremiere->attributes['stock_actuel'] ?? 0;
            $valeur_stock = $stock_actuel * $matierePremiere->prix_achat_moyen;

            $attributes = $matierePremiere->getAttributes();
            $data = $matierePremiere->toArray();
            $data['valeur_stock'] = $valeur_stock;

            // Formater les dates de manière sécurisée
            if (isset($attributes['created_at'])) {
                $data['created_at'] = $this->formatDateSafely($attributes['created_at']);
            }
            if (isset($attributes['updated_at'])) {
                $data['updated_at'] = $this->formatDateSafely($attributes['updated_at']);
            }

            return response()->json($data);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement de la matière première', [
                'matiere_premiere_id' => $matierePremiere->id ?? null, 'matiere_premiere_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('matieres_premieres', $matierePremiere->id ?? null),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement de la matière première'], 500);
        }
    }

    /**
     * Créer une nouvelle matière première
     */
    public function store(Request $request): JsonResponse
    {
        // Debug: afficher les données reçues
        Log::info('Données reçues pour création MP:', $request->all());

        $data = $request->validate([
            'code' => 'required|string|unique:matieres_premieres,code|max:20',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie_id' => 'nullable|exists:categories_mp,id',

            'categorie_uuid' => 'nullable|exists:categories_mp,uuid',
            'unite' => 'nullable|string|max:50',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'stock_actuel' => 'nullable|numeric|min:0',
            'valeur_stock' => 'nullable|numeric|min:0',
            'prix_achat_moyen' => 'nullable|numeric|min:0',
            'prix_vente' => 'nullable|numeric|min:0',
            'taux_tva' => 'nullable|numeric|min:0|max:100',
            'fournisseur_principal' => 'nullable|string|max:255',
            'code_fournisseur' => 'nullable|string|max:100',
            'delai_livraison' => 'nullable|integer|min:0|max:365',
            'emplacement' => 'nullable|string|max:255',
            'conditions_stockage' => 'nullable|string|in:refrigere,congele,sec,humide,ventile,obscurite',
            'compte_comptable' => 'nullable|string|max:20',
            'responsable_id' => 'nullable|exists:users,id',

            'responsable_uuid' => 'nullable|exists:users,uuid',
            'rotation_stocks' => 'nullable|integer|min:0',
            'consommation_mensuelle' => 'nullable|numeric|min:0',
            'cout_possession' => 'nullable|numeric|min:0|max:100',
            'niveau_criticite' => 'nullable|string|in:faible,moyen,eleve,critique',
            'actif' => 'boolean',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'categorie' => 'categories_mp',
            'responsable' => 'users',
        ]);

        // Valeurs par défaut
        $data['seuil_alerte'] = $data['seuil_alerte'] ?? 0;
        $data['stock_actuel'] = $data['stock_actuel'] ?? 0;
        $data['valeur_stock'] = $data['valeur_stock'] ?? 0;
        $data['prix_achat_moyen'] = $data['prix_achat_moyen'] ?? 0;
        $data['prix_vente'] = $data['prix_vente'] ?? 0;
        $data['taux_tva'] = $data['taux_tva'] ?? 0;
        $data['delai_livraison'] = $data['delai_livraison'] ?? 7;
        $data['rotation_stocks'] = $data['rotation_stocks'] ?? 12;
        $data['consommation_mensuelle'] = $data['consommation_mensuelle'] ?? 0;
        $data['cout_possession'] = $data['cout_possession'] ?? 25;
        $data['niveau_criticite'] = $data['niveau_criticite'] ?? 'moyen';
        $data['actif'] = $data['actif'] ?? true;

        try {
            DB::beginTransaction();

            $matierePremiere = MatierePremiere::create($data);
            $matierePremiere->load(['categorie']);

            // Synchroniser automatiquement vers la table articles
            $syncService = new \App\Services\ArticleSyncService;
            $syncService->syncMatierePremiere($matierePremiere);

            DB::commit();

            Log::info('Matière première créée et synchronisée', [
                'matiere_premiere_id' => $matierePremiere->id, 'matiere_premiere_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('matieres_premieres', $matierePremiere->id),
                'code' => $matierePremiere->code,
            ]);

            return response()->json($matierePremiere, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de la matière première', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);
            throw $e;
        }
    }

    /**
     * Mettre à jour une matière première
     */
    public function update(Request $request, MatierePremiere $matierePremiere): JsonResponse
    {
        // Debug: afficher les données reçues
        Log::info('Données reçues pour modification MP:', $request->all());

        $data = $request->validate([
            'code' => 'required|string|unique:matieres_premieres,code,'.$matierePremiere->id.'|max:20',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie_id' => 'nullable|exists:categories_mp,id',

            'categorie_uuid' => 'nullable|exists:categories_mp,uuid',
            'unite' => 'nullable|string|max:50',
            'seuil_alerte' => 'nullable|numeric|min:0',
            'stock_actuel' => 'nullable|numeric|min:0',
            'valeur_stock' => 'nullable|numeric|min:0',
            'prix_achat_moyen' => 'nullable|numeric|min:0',
            'prix_vente' => 'nullable|numeric|min:0',
            'taux_tva' => 'nullable|numeric|min:0|max:100',
            'fournisseur_principal' => 'nullable|string|max:255',
            'code_fournisseur' => 'nullable|string|max:100',
            'delai_livraison' => 'nullable|integer|min:0|max:365',
            'emplacement' => 'nullable|string|max:255',
            'conditions_stockage' => 'nullable|string|in:refrigere,congele,sec,humide,ventile,obscurite',
            'compte_comptable' => 'nullable|string|max:20',
            'responsable_id' => 'nullable|exists:users,id',

            'responsable_uuid' => 'nullable|exists:users,uuid',
            'rotation_stocks' => 'nullable|integer|min:0',
            'consommation_mensuelle' => 'nullable|numeric|min:0',
            'cout_possession' => 'nullable|numeric|min:0|max:100',
            'niveau_criticite' => 'nullable|string|in:faible,moyen,eleve,critique',
            'actif' => 'boolean',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'categorie' => 'categories_mp',
            'responsable' => 'users',
        ]);

        // Valeurs par défaut
        $data['seuil_alerte'] = $data['seuil_alerte'] ?? 0;
        $data['stock_actuel'] = $data['stock_actuel'] ?? 0;
        $data['valeur_stock'] = $data['valeur_stock'] ?? 0;
        $data['prix_achat_moyen'] = $data['prix_achat_moyen'] ?? 0;
        $data['prix_vente'] = $data['prix_vente'] ?? 0;
        $data['taux_tva'] = $data['taux_tva'] ?? 0;
        $data['delai_livraison'] = $data['delai_livraison'] ?? 7;
        $data['rotation_stocks'] = $data['rotation_stocks'] ?? 12;
        $data['consommation_mensuelle'] = $data['consommation_mensuelle'] ?? 0;
        $data['cout_possession'] = $data['cout_possession'] ?? 25;
        $data['niveau_criticite'] = $data['niveau_criticite'] ?? 'moyen';
        $data['actif'] = $data['actif'] ?? true;

        try {
            DB::beginTransaction();

            $matierePremiere->update($data);
            $matierePremiere->load(['categorie', 'responsable']);

            // Le stock_actuel est déjà défini dans $data, pas besoin de le recalculer
            $stock_actuel = $matierePremiere->attributes['stock_actuel'] ?? 0;
            $matierePremiere->valeur_stock = $stock_actuel * $matierePremiere->prix_achat_moyen;

            // Synchroniser automatiquement vers la table articles
            $syncService = new \App\Services\ArticleSyncService;
            $syncService->syncMatierePremiere($matierePremiere);

            DB::commit();

            // Debug: afficher les données après mise à jour
            Log::info('MP après mise à jour:', $matierePremiere->toArray());

            return response()->json($matierePremiere);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour de la matière première', [
                'matiere_premiere_id' => $matierePremiere->id, 'matiere_premiere_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('matieres_premieres', $matierePremiere->id),
                'error' => $e->getMessage(),
                'data' => $data,
            ]);
            throw $e;
        }
    }

    /**
     * Supprimer une matière première
     */
    public function destroy(MatierePremiere $matierePremiere): JsonResponse
    {
        $matierePremiere->delete();

        return response()->json(null, 204);
    }

    /**
     * Obtenir les séries/lots d'une matière première
     */
    public function getSeries(MatierePremiere $matierePremiere): JsonResponse
    {
        $series = $matierePremiere->series()
            ->with(['fournisseur'])
            ->orderBy('date_reception', 'desc')
            ->get();

        return response()->json($series);
    }

    /**
     * Obtenir les mouvements d'une matière première
     */
    public function getMouvements(MatierePremiere $matierePremiere): JsonResponse
    {
        // Pour l'instant, on retourne les séries comme mouvements
        // Plus tard, on pourra créer une vraie table de mouvements
        $mouvements = $matierePremiere->series()
            ->with(['fournisseur'])
            ->orderBy('date_reception', 'desc')
            ->get()
            ->map(function ($serie) {
                return [
                    'id' => $serie->id,
                    'date' => $serie->date_reception,
                    'type' => 'entree',
                    'quantite' => $serie->quantite,
                    'raison' => 'Réception série/lot',
                    'reference' => $serie->numero_lot,
                ];
            });

        return response()->json($mouvements);
    }

    /**
     * Exporter les matières premières
     */
    public function export($format): JsonResponse
    {
        $matieresPremieres = MatierePremiere::with(['categorie'])
            ->orderBy('nom')
            ->get();

        foreach ($matieresPremieres as $mp) {
            $mp->stock_actuel = $mp->getStockActuel();
        }

        // Pour l'instant, on retourne juste les données
        // Plus tard, on pourra implémenter l'export réel
        return response()->json([
            'format' => $format,
            'data' => $matieresPremieres,
        ]);
    }

    /**
     * Générer un code unique pour une nouvelle matière première
     */
    public function genererCode(): JsonResponse
    {
        $annee = date('Y');
        $prefixe = 'MP';

        // Trouver le dernier code utilisé pour cette année
        $dernierCode = MatierePremiere::where('code', 'like', $prefixe.$annee.'%')
            ->orderBy('code', 'desc')
            ->first();

        if ($dernierCode) {
            // Extraire le numéro séquentiel
            $partieNumerique = substr($dernierCode->code, strlen($prefixe.$annee));
            $dernierNumero = (int) $partieNumerique;
            $nouveauNumero = $dernierNumero + 1;
        } else {
            $nouveauNumero = 1;
        }

        // Formater le code avec le numéro séquentiel sur 4 chiffres
        $code = $prefixe.$annee.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);

        // Vérifier que le code n'existe pas déjà (au cas où)
        $tentatives = 0;
        $maxTentatives = 10;

        while (MatierePremiere::where('code', $code)->exists() && $tentatives < $maxTentatives) {
            $tentatives++;
            $nouveauNumero++;
            $code = $prefixe.$annee.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);
        }

        // Si on a trop de tentatives, utiliser un timestamp
        if ($tentatives >= $maxTentatives) {
            $timestamp = time();
            $random = rand(1, 999);
            $code = $prefixe.$annee.str_pad($random, 4, '0', STR_PAD_LEFT);

            // S'assurer que le code est unique
            while (MatierePremiere::where('code', $code)->exists()) {
                $random = rand(1, 999);
                $code = $prefixe.$annee.str_pad($random, 4, '0', STR_PAD_LEFT);
            }
        }

        return response()->json([
            'code' => $code,
            'format' => $prefixe.$annee.'XXXX (où XXXX est un numéro séquentiel)',
        ]);
    }
}
