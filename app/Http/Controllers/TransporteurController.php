<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Transporteur;
use App\Models\Livraison;
use App\Models\BordereauLivraison;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TransporteurController extends Controller
{
    /**
     * Afficher la liste des transporteurs
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Transporteur::query();

            // Recherche par nom, téléphone, email
            if ($request->has('recherche') && !empty($request->recherche)) {
                $query->recherche($request->recherche);
            }

            // Filtre par statut
            if ($request->has('statut') && !empty($request->statut)) {
                if ($request->statut === 'actif') {
                    $query->actif();
                } elseif ($request->statut === 'inactif') {
                    $query->inactif();
                }
            }

            // Filtre par zone géographique
            if ($request->has('zone') && !empty($request->zone)) {
                $query->parZone($request->zone);
            }

            // Filtre par type de véhicule
            if ($request->has('type_vehicule') && !empty($request->type_vehicule)) {
                $query->parTypeVehicule($request->type_vehicule);
            }

            // Tri
            $sortBy = $request->get('sort_by', 'nom');
            $sortOrder = $request->get('sort_order', 'asc');
            $query->orderBy($sortBy, $sortOrder);

            // Ajouter les compteurs de relations
            $query->withCount(['livraisons', 'bordereauxLivraison']);

            // Pagination
            $perPage = $request->get('per_page', 15);
            $transporteurs = $query->paginate($perPage);

            return response()->json($transporteurs);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des transporteurs: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Afficher un transporteur spécifique avec statistiques détaillées
     */
    public function show(Transporteur $transporteur): JsonResponse
    {
        try {
            // Charger les relations et les compteurs
            $transporteur->loadCount(['livraisons', 'bordereauxLivraison']);

            // Ajouter des statistiques détaillées
            $stats = [
                'livraisons_count' => $transporteur->livraisons_count,
                'bordereaux_count' => $transporteur->bordereaux_livraison_count,
                'livraisons_en_cours' => $transporteur->livraisons()->where('statut', 'en_cours')->count(),
                'livraisons_terminees' => $transporteur->livraisons()->where('statut', 'terminee')->count(),
                'bordereaux_valides' => $transporteur->bordereauxLivraison()->where('statut', 'valide')->count(),
                'bordereaux_en_attente' => $transporteur->bordereauxLivraison()->where('statut', 'en_attente')->count(),
                'performance' => $transporteur->statistiques_performance,
                'statut_agrement' => $transporteur->statut_agrement,
                'zones_couverture' => $transporteur->getZonesCouverture(),
                'info_suppression' => $transporteur->getInfoSuppression()
            ];

            $transporteur->stats = $stats;

            return response()->json($transporteur);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Transporteur non trouvé: ' . $e->getMessage()], 404);
        }
    }

    /**
     * Créer un nouveau transporteur
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'nom' => 'required|string|max:255',
                'adresse' => 'nullable|string|max:500',
                'telephone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'contact_principal' => 'nullable|string|max:255',
                'numero_agrement' => 'nullable|string|max:100',
                'actif' => 'boolean',
                'ville' => 'nullable|string|max:100',
                'pays' => 'nullable|string|max:100',
                'zone_geographique' => 'nullable|string|max:100',
                'zone_couverture' => 'nullable|string',
                'type_vehicule' => 'nullable|string|max:100',
                'capacite_charge' => 'nullable|numeric|min:0',
                'tarif_base' => 'nullable|numeric|min:0',
                'tarif_km' => 'nullable|numeric|min:0',
                'tarif_kg' => 'nullable|numeric|min:0',
                'date_agrement' => 'nullable|date',
                'date_expiration_agrement' => 'nullable|date|after_or_equal:date_agrement',
                'notes' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => 'Erreur de validation', 'details' => $validator->errors()], 422);
            }

            $data = $validator->validated();
            
            // Traitement des zones de couverture
            if (isset($data['zone_couverture']) && is_array($data['zone_couverture'])) {
                $data['zone_couverture'] = implode(', ', array_filter($data['zone_couverture']));
            }

            $transporteur = Transporteur::create($data);

            // Charger les compteurs pour la réponse
            $transporteur->loadCount(['livraisons', 'bordereauxLivraison']);

            return response()->json([
                'message' => 'Transporteur créé avec succès',
                'transporteur' => $transporteur
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Erreur de validation', 'details' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la création du transporteur: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Mettre à jour un transporteur
     */
    public function update(Request $request, Transporteur $transporteur): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'nom' => 'required|string|max:255',
                'adresse' => 'nullable|string|max:500',
                'telephone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'contact_principal' => 'nullable|string|max:255',
                'numero_agrement' => 'nullable|string|max:100',
                'actif' => 'boolean',
                'ville' => 'nullable|string|max:100',
                'pays' => 'nullable|string|max:100',
                'zone_geographique' => 'nullable|string|max:100',
                'zone_couverture' => 'nullable|string',
                'type_vehicule' => 'nullable|string|max:100',
                'capacite_charge' => 'nullable|numeric|min:0',
                'tarif_base' => 'nullable|numeric|min:0',
                'tarif_km' => 'nullable|numeric|min:0',
                'tarif_kg' => 'nullable|numeric|min:0',
                'date_agrement' => 'nullable|date',
                'date_expiration_agrement' => 'nullable|date|after_or_equal:date_agrement',
                'notes' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => 'Erreur de validation', 'details' => $validator->errors()], 422);
            }

            $data = $validator->validated();
            
            // Traitement des zones de couverture
            if (isset($data['zone_couverture']) && is_array($data['zone_couverture'])) {
                $data['zone_couverture'] = implode(', ', array_filter($data['zone_couverture']));
            }

            $transporteur->update($data);

            // Charger les compteurs pour la réponse
            $transporteur->loadCount(['livraisons', 'bordereauxLivraison']);

            return response()->json([
                'message' => 'Transporteur mis à jour avec succès',
                'transporteur' => $transporteur
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Erreur de validation', 'details' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la mise à jour du transporteur: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Supprimer un transporteur
     */
    public function destroy(Transporteur $transporteur): JsonResponse
    {
        try {
            $infoSuppression = $transporteur->getInfoSuppression();
            
            if (!$infoSuppression['peut_supprimer']) {
                return response()->json([
                    'error' => 'Impossible de supprimer ce transporteur',
                    'message' => $infoSuppression['message']
                ], 400);
            }

            $transporteur->delete();
            return response()->json(['message' => 'Transporteur supprimé avec succès']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la suppression du transporteur: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les statistiques des transporteurs
     */
    public function statistiques(): JsonResponse
    {
        try {
            $stats = [
                'total_transporteurs' => Transporteur::count(),
                'transporteurs_actifs' => Transporteur::actif()->count(),
                'transporteurs_inactifs' => Transporteur::inactif()->count(),
                'livraisons_en_cours' => Livraison::where('statut', 'en_cours')->count(),
                'livraisons_terminees' => Livraison::where('statut', 'terminee')->count(),
                'bordereaux_associes' => BordereauLivraison::whereNotNull('transporteur_id')->count(),
                'bordereaux_valides' => BordereauLivraison::whereNotNull('transporteur_id')->where('statut', 'valide')->count(),
                'bordereaux_en_attente' => BordereauLivraison::whereNotNull('transporteur_id')->where('statut', 'en_attente')->count(),
                'top_transporteurs' => Transporteur::withCount('livraisons')
                    ->orderBy('livraisons_count', 'desc')
                    ->limit(5)
                    ->get(['id', 'nom', 'livraisons_count']),
                'repartition_zones' => Transporteur::select('zone_geographique', DB::raw('count(*) as total'))
                    ->whereNotNull('zone_geographique')
                    ->groupBy('zone_geographique')
                    ->get(),
                'repartition_types_vehicules' => Transporteur::select('type_vehicule', DB::raw('count(*) as total'))
                    ->whereNotNull('type_vehicule')
                    ->groupBy('type_vehicule')
                    ->get()
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du calcul des statistiques: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Activer/Désactiver un transporteur
     */
    public function toggleStatut(Transporteur $transporteur): JsonResponse
    {
        try {
            $ancienStatut = $transporteur->actif;
            $transporteur->toggleStatut();
            
            $nouveauStatut = $transporteur->actif ? 'activé' : 'désactivé';
            $ancienStatutLabel = $ancienStatut ? 'actif' : 'inactif';
            
            return response()->json([
                'message' => "Transporteur {$nouveauStatut} avec succès",
                'ancien_statut' => $ancienStatutLabel,
                'nouveau_statut' => $nouveauStatut,
                'transporteur' => $transporteur
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du changement de statut: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les transporteurs actifs pour les formulaires
     */
    public function getActifs(): JsonResponse
    {
        try {
            $transporteurs = Transporteur::actif()
                ->orderBy('nom')
                ->get(['id', 'nom', 'telephone', 'zone_geographique', 'type_vehicule']);
            
            return response()->json($transporteurs);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des transporteurs actifs: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les transporteurs par zone
     */
    public function getParZone(Request $request): JsonResponse
    {
        try {
            $zone = $request->get('zone');
            
            if (!$zone) {
                return response()->json(['error' => 'Zone requise'], 400);
            }

            $transporteurs = Transporteur::actif()
                ->parZone($zone)
                ->orderBy('nom')
                ->get(['id', 'nom', 'telephone', 'type_vehicule', 'capacite_charge']);
            
            return response()->json($transporteurs);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des transporteurs par zone: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Calculer le tarif pour une livraison
     */
    public function calculerTarif(Request $request, Transporteur $transporteur): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'distance' => 'required|numeric|min:0',
                'poids' => 'required|numeric|min:0'
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => 'Erreur de validation', 'details' => $validator->errors()], 422);
            }

            $data = $validator->validated();
            $tarif = $transporteur->calculerTarif($data['distance'], $data['poids']);

            return response()->json([
                'transporteur' => $transporteur->nom,
                'distance' => $data['distance'],
                'poids' => $data['poids'],
                'tarif_calcule' => $tarif,
                'tarif_base' => $transporteur->tarif_base,
                'tarif_km' => $transporteur->tarif_km,
                'tarif_kg' => $transporteur->tarif_kg
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du calcul du tarif: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les statistiques mensuelles d'un transporteur
     */
    public function statistiquesMensuelles(Request $request, Transporteur $transporteur): JsonResponse
    {
        try {
            $mois = $request->get('mois', now()->month);
            $annee = $request->get('annee', now()->year);

            $stats = $transporteur->getStatistiquesMensuelles($mois, $annee);

            return response()->json([
                'transporteur' => $transporteur->nom,
                'periode' => [
                    'mois' => $mois,
                    'annee' => $annee,
                    'mois_nom' => date('F', mktime(0, 0, 0, $mois, 1))
                ],
                'statistiques' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du calcul des statistiques mensuelles: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Rechercher des transporteurs
     */
    public function rechercher(Request $request): JsonResponse
    {
        try {
            $term = $request->get('term');
            
            if (!$term) {
                return response()->json(['error' => 'Terme de recherche requis'], 400);
            }

            $transporteurs = Transporteur::recherche($term)
                ->actif()
                ->orderBy('nom')
                ->limit(10)
                ->get(['id', 'nom', 'telephone', 'zone_geographique', 'type_vehicule']);

            return response()->json($transporteurs);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la recherche: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Exporter les transporteurs
     */
    public function export(Request $request): JsonResponse
    {
        try {
            $format = $request->get('format', 'json');
            $query = Transporteur::query();

            // Appliquer les filtres
            if ($request->filled('recherche')) {
                $query->recherche($request->recherche);
            }

            if ($request->filled('statut')) {
                if ($request->statut === 'actif') {
                    $query->actif();
                } elseif ($request->statut === 'inactif') {
                    $query->inactif();
                }
            }

            if ($request->filled('zone')) {
                $query->parZone($request->zone);
            }

            if ($request->filled('type_vehicule')) {
                $query->parTypeVehicule($request->type_vehicule);
            }

            $transporteurs = $query->withCount(['livraisons', 'bordereauxLivraison'])
                ->orderBy('nom')
                ->get();

            switch ($format) {
                case 'csv':
                    // Logique d'export CSV
                    return response()->json(['message' => 'Export CSV en cours de développement']);
                case 'pdf':
                    // Logique d'export PDF
                    return response()->json(['message' => 'Export PDF en cours de développement']);
                default:
                    return response()->json($transporteurs);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de l\'export: ' . $e->getMessage()], 500);
        }
    }
}
