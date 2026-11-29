<?php

namespace App\Http\Controllers;

use App\Models\MatierePremiere;
use App\Models\SortieStockMP;
use App\Services\ComptabilisationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SortieStockMPController extends Controller
{
    private $comptabilisationService;

    public function __construct()
    {
        $this->comptabilisationService = new ComptabilisationService;
    }

    /**
     * Afficher la liste des sorties ponctuelles
     */
    public function index(): JsonResponse
    {
        $sorties = SortieStockMP::with(['matierePremiere'])
            ->orderBy('date_sortie', 'desc')
            ->get();

        return response()->json($sorties);
    }

    /**
     * Afficher une sortie spécifique
     */
    public function show(SortieStockMP $sortieStockMP): JsonResponse
    {
        $sortieStockMP->load(['matierePremiere']);

        return response()->json($sortieStockMP);
    }

    /**
     * Créer une nouvelle sortie ponctuelle
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference' => 'required|string|unique:sorties_stock_mp,reference',
            'matiere_premiere_id' => 'required_without:matiere_premiere_uuid|nullable|exists:matieres_premieres,id',

            'matiere_premiere_uuid' => 'required_without:matiere_premiere_id|nullable|exists:matieres_premieres,uuid',
            'quantite_sortie' => 'required|numeric|min:0.01',
            'type_usage' => 'required|in:test,maintenance,formation,bureau,autre',
            'date_sortie' => 'required|date',
            'responsable' => 'required|string|max:255',
            'motif' => 'nullable|string',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'matiere_premiere' => 'matieres_premieres',
        ]);

        DB::beginTransaction();
        try {
            $matierePremiere = MatierePremiere::find($data['matiere_premiere_id'] ?? null);
            $stockDisponible = $matierePremiere->getStockActuel();

            if ($stockDisponible < $data['quantite_sortie']) {
                DB::rollBack();

                return response()->json([
                    'error' => "Stock insuffisant pour {$matierePremiere->nom}. Disponible: {$stockDisponible}, Demande: {$data['quantite_sortie']}",
                ], 400);
            }

            // Créer la sortie ponctuelle
            $sortie = SortieStockMP::create($data);

            // Générer les écritures comptables
            $ecritures = $this->comptabilisationService->genererEcrituresSortiePonctuelle($sortie);
            $this->comptabilisationService->enregistrerEcritures($ecritures, null, 'sortie_stock_mp', $sortie->id);

            DB::commit();

            $sortie->load(['matierePremiere']);

            return response()->json($sortie, 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Mettre à jour une sortie ponctuelle
     */
    public function update(Request $request, SortieStockMP $sortieStockMP): JsonResponse
    {
        $data = $request->validate([
            'reference' => 'required|string|unique:sorties_stock_mp,reference,'.$sortieStockMP->id,
            'matiere_premiere_id' => 'required_without:matiere_premiere_uuid|nullable|exists:matieres_premieres,id',

            'matiere_premiere_uuid' => 'required_without:matiere_premiere_id|nullable|exists:matieres_premieres,uuid',
            'quantite_sortie' => 'required|numeric|min:0.01',
            'type_usage' => 'required|in:test,maintenance,formation,bureau,autre',
            'date_sortie' => 'required|date',
            'responsable' => 'required|string|max:255',
            'motif' => 'nullable|string',
        ]);

        $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
            'matiere_premiere' => 'matieres_premieres',
        ]);

        // Vérifier le stock si la quantité a changé
        if ($data['quantite_sortie'] !== $sortieStockMP->quantite_sortie) {
            $matierePremiere = MatierePremiere::find($data['matiere_premiere_id'] ?? null);
            $stockDisponible = $matierePremiere->getStockActuel();
            $difference = $data['quantite_sortie'] - $sortieStockMP->quantite_sortie;

            if ($difference > 0 && $stockDisponible < $difference) {
                return response()->json([
                    'error' => "Stock insuffisant pour {$matierePremiere->nom}. Disponible: {$stockDisponible}, Demande supplémentaire: {$difference}",
                ], 400);
            }
        }

        $sortieStockMP->update($data);

        $sortieStockMP->load(['matierePremiere']);

        return response()->json($sortieStockMP);
    }

    /**
     * Supprimer une sortie ponctuelle
     */
    public function destroy(SortieStockMP $sortieStockMP): JsonResponse
    {
        $sortieStockMP->delete();

        return response()->json(null, 204);
    }

    /**
     * Exporter les sorties ponctuelles
     */
    public function export($format): JsonResponse
    {
        $sorties = SortieStockMP::with(['matierePremiere'])
            ->orderBy('date_sortie', 'desc')
            ->get();

        // Pour l'instant, on retourne juste les données
        // Plus tard, on pourra implémenter l'export réel
        return response()->json([
            'format' => $format,
            'data' => $sorties,
        ]);
    }
}
