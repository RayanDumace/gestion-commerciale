<?php

namespace App\Http\Controllers;

use App\Models\SerieLot;
use App\Services\ComptabilisationService;
use App\Traits\FormatsDatesSafely;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SerieLotController extends Controller
{
    use FormatsDatesSafely;

    private $comptabilisationService;

    public function __construct()
    {
        $this->comptabilisationService = new ComptabilisationService;
    }

    /**
     * Afficher la liste des séries/lots
     */
    public function index(): JsonResponse
    {
        try {
            $series = SerieLot::with(['matierePremiere', 'fournisseur'])
                ->orderBy('date_reception', 'desc')
                ->get();

            $controller = $this;
            $formatted = $series->map(function ($serie) use ($controller) {
                $attributes = $serie->getAttributes();
                $data = $serie->toArray();

                // Formater les dates de manière sécurisée
                foreach (['created_at', 'updated_at', 'date_reception', 'date_fabrication', 'date_peremption'] as $dateField) {
                    if (isset($attributes[$dateField])) {
                        $data[$dateField] = $controller->formatDateSafely($attributes[$dateField]);
                    }
                }

                return $data;
            });

            return response()->json($formatted);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du chargement des séries/lots', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement des séries/lots'], 500);
        }
    }

    /**
     * Afficher une série spécifique
     */
    public function show(SerieLot $serieLot): JsonResponse
    {
        try {
            $serieLot->load(['matierePremiere', 'fournisseur']);

            $attributes = $serieLot->getAttributes();
            $data = $serieLot->toArray();

            // Formater les dates de manière sécurisée
            foreach (['created_at', 'updated_at', 'date_reception', 'date_fabrication', 'date_peremption'] as $dateField) {
                if (isset($attributes[$dateField])) {
                    $data[$dateField] = $this->formatDateSafely($attributes[$dateField]);
                }
            }

            return response()->json($data);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du chargement de la série/lot', [
                'serie_lot_id' => $serieLot->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur lors du chargement de la série/lot'], 500);
        }
    }

    /**
     * Créer une nouvelle série/lot
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'numero_lot' => 'required|string|unique:series_lots,numero_lot',
            'matiere_premiere_id' => 'required_without:matiere_premiere_uuid|nullable|exists:matieres_premieres,id',

            'matiere_premiere_uuid' => 'required_without:matiere_premiere_id|nullable|exists:matieres_premieres,uuid',
            'quantite' => 'required|numeric|min:0.01',
            'prix_unitaire' => 'required|numeric|min:0',
            'fournisseur_id' => 'nullable|exists:clients,id',

            'fournisseur_uuid' => 'nullable|exists:clients,uuid',
            'date_reception' => 'required|date',
            'date_fabrication' => 'nullable|date',
            'date_peremption' => 'nullable|date',
            'numero_facture' => 'nullable|string',
            'observations' => 'nullable|string',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'matiere_premiere' => 'matieres_premieres',
            'fournisseur' => 'clients',
        ]);

        DB::beginTransaction();
        try {
            // Initialiser quantite_restante avec quantite
            $data['quantite_restante'] = $data['quantite'];

            // Créer la série/lot
            $serieLot = SerieLot::create($data);

            // Générer les écritures comptables
            $ecritures = $this->comptabilisationService->genererEcrituresReceptionMP($serieLot);
            $this->comptabilisationService->enregistrerEcritures($ecritures, null, 'serie_lot', $serieLot->id);

            DB::commit();

            $serieLot->load(['matierePremiere', 'fournisseur']);

            return response()->json($serieLot, 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Mettre à jour une série/lot
     */
    public function update(Request $request, SerieLot $serieLot): JsonResponse
    {
        $data = $request->validate([
            'numero_lot' => 'required|string|unique:series_lots,numero_lot,'.$serieLot->id,
            'matiere_premiere_id' => 'required_without:matiere_premiere_uuid|nullable|exists:matieres_premieres,id',

            'matiere_premiere_uuid' => 'required_without:matiere_premiere_id|nullable|exists:matieres_premieres,uuid',
            'quantite' => 'required|numeric|min:0.01',
            'prix_unitaire' => 'required|numeric|min:0',
            'fournisseur_id' => 'nullable|exists:clients,id',

            'fournisseur_uuid' => 'nullable|exists:clients,uuid',
            'date_reception' => 'required|date',
            'date_fabrication' => 'nullable|date',
            'date_peremption' => 'nullable|date',
            'numero_facture' => 'nullable|string',
            'observations' => 'nullable|string',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'matiere_premiere' => 'matieres_premieres',
            'fournisseur' => 'clients',
        ]);

        // Mettre à jour quantite_restante si la quantité a changé
        if ($data['quantite'] !== $serieLot->quantite) {
            $difference = $data['quantite'] - $serieLot->quantite;
            $data['quantite_restante'] = $serieLot->quantite_restante + $difference;
        }

        $serieLot->update($data);

        $serieLot->load(['matierePremiere', 'fournisseur']);

        return response()->json($serieLot);
    }

    /**
     * Supprimer une série/lot
     */
    public function destroy(SerieLot $serieLot): JsonResponse
    {
        $serieLot->delete();

        return response()->json(null, 204);
    }

    /**
     * Obtenir les mouvements d'une série
     */
    public function getMouvements(SerieLot $serieLot): JsonResponse
    {
        // Pour l'instant, on retourne les informations de base
        // Plus tard, on pourra créer une vraie table de mouvements
        $mouvements = [
            [
                'id' => $serieLot->id,
                'date' => $serieLot->date_reception,
                'type' => 'entree',
                'quantite' => $serieLot->quantite,
                'raison' => 'Réception initiale',
                'reference' => $serieLot->numero_lot,
            ],
        ];

        return response()->json($mouvements);
    }

    /**
     * Exporter les séries/lots
     */
    public function export($format): JsonResponse
    {
        $series = SerieLot::with(['matierePremiere', 'fournisseur'])
            ->orderBy('date_reception', 'desc')
            ->get();

        // Pour l'instant, on retourne juste les données
        // Plus tard, on pourra implémenter l'export réel
        return response()->json([
            'format' => $format,
            'data' => $series,
        ]);
    }
}
