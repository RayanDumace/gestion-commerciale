<?php

namespace App\Http\Controllers;

use App\Models\EcritureComptableProduction;
use App\Models\MatierePremiereProduite;
use App\Models\MarchandiseProduite;
use App\Models\OrdreProductionMP;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class EcritureComptableProductionController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Charger toutes les écritures avec leurs relations
            $query = EcritureComptableProduction::with([
                'matierePremiereProduite.matierePremiere',
                'marchandiseProduite.marchandise',
                'ordreProduction',
                'ordreProductionNormal',
                'responsable'
            ]);

            // Filtre par type de production si spécifié
            if ($request->has('type_production')) {
                $typeProduction = $request->get('type_production');
                $query->where('type_production', $typeProduction);
            }

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('compte_debit')) {
                $query->where('compte_debit', 'like', '%' . $request->compte_debit . '%');
            }

            if ($request->has('compte_credit')) {
                $query->where('compte_credit', 'like', '%' . $request->compte_credit . '%');
            }

            if ($request->has('numero_ecriture')) {
                $query->where('numero_ecriture', 'like', '%' . $request->numero_ecriture . '%');
            }

            // Tri
            $sortBy = $request->get('sort_by', 'date_ecriture');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $ecritures = $query->paginate(20);

            return response()->json($ecritures);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des écritures comptables: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la récupération des écritures comptables'], 500);
        }
    }

    public function show($id)
    {
        try {
            $ecriture = EcritureComptableProduction::with([
                'matierePremiereProduite.matierePremiere',
                'marchandiseProduite.marchandise',
                'ordreProduction',
                'responsable'
            ])->findOrFail($id);

            return response()->json($ecriture);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'écriture comptable: ' . $e->getMessage());
            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'date_ecriture' => 'required|date',
                'libelle' => 'required|string|max:255',
                'description' => 'nullable|string',
                'matiere_premiere_produite_id' => 'required|exists:matieres_premieres_produites,id',
                'ordre_production_m_p_id' => 'required|exists:ordre_production_m_p_s,id',
                'compte_debit' => 'required|string|max:10',
                'compte_credit' => 'required|string|max:10',
                'montant_debit' => 'required|numeric|min:0',
                'montant_credit' => 'required|numeric|min:0',
                'montant_ht' => 'required|numeric|min:0',
                'montant_tva' => 'nullable|numeric|min:0',
                'montant_ttc' => 'required|numeric|min:0',
                'type_ecriture' => 'required|in:debut_production,fin_production,consommation_mp,production_mp',
                'notes' => 'nullable|string',
                'responsable_id' => 'nullable|exists:users,id'
            ]);

            DB::beginTransaction();

            $ecriture = new EcritureComptableProduction($validated);
            $ecriture->numero_ecriture = $ecriture->genererNumero();
            $ecriture->responsable_id = $validated['responsable_id'] ?? Auth::id();
            $ecriture->save();

            DB::commit();

            $ecriture->load(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);

            return response()->json([
                'message' => 'Écriture comptable créée avec succès',
                'ecriture' => $ecriture
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de l\'écriture comptable: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la création de l\'écriture comptable'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $ecriture = EcritureComptableProduction::findOrFail($id);

            if (!$ecriture->peutEtreModifiee()) {
                return response()->json(['message' => 'Cette écriture ne peut plus être modifiée'], 422);
            }

            $validated = $request->validate([
                'date_ecriture' => 'required|date',
                'libelle' => 'required|string|max:255',
                'description' => 'nullable|string',
                'compte_debit' => 'required|string|max:10',
                'compte_credit' => 'required|string|max:10',
                'montant_debit' => 'required|numeric|min:0',
                'montant_credit' => 'required|numeric|min:0',
                'montant_ht' => 'required|numeric|min:0',
                'montant_tva' => 'nullable|numeric|min:0',
                'montant_ttc' => 'required|numeric|min:0',
                'notes' => 'nullable|string'
            ]);

            DB::beginTransaction();

            $ecriture->update($validated);

            DB::commit();

            $ecriture->load(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);

            return response()->json([
                'message' => 'Écriture comptable mise à jour avec succès',
                'ecriture' => $ecriture
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour de l\'écriture comptable: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la mise à jour de l\'écriture comptable'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $ecriture = EcritureComptableProduction::findOrFail($id);

            if (!$ecriture->peutEtreModifiee()) {
                return response()->json(['message' => 'Cette écriture ne peut plus être supprimée'], 422);
            }

            DB::beginTransaction();

            $ecriture->delete();

            DB::commit();

            return response()->json(['message' => 'Écriture comptable supprimée avec succès']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la suppression de l\'écriture comptable: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la suppression de l\'écriture comptable'], 500);
        }
    }

    public function valider($id)
    {
        try {
            $ecriture = EcritureComptableProduction::findOrFail($id);

            if (!$ecriture->peutEtreValidee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être validée'], 422);
            }

            DB::beginTransaction();

            $ecriture->valider();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable validée avec succès',
                'ecriture' => $ecriture
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'écriture comptable: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la validation de l\'écriture comptable'], 500);
        }
    }

    public function annuler($id)
    {
        try {
            $ecriture = EcritureComptableProduction::findOrFail($id);

            if (!$ecriture->peutEtreAnnulee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être annulée'], 422);
            }

            DB::beginTransaction();

            $ecriture->annuler();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable annulée avec succès',
                'ecriture' => $ecriture
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'écriture comptable: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'annulation de l\'écriture comptable'], 500);
        }
    }

    public function genererEcrituresProduction($productionId, $typeProduction = 'mp')
    {
        try {
            DB::beginTransaction();

            if ($typeProduction === 'mp') {
                $production = MatierePremiereProduite::with(['ordreProduction', 'matierePremiere'])->findOrFail($productionId);
                $nomProduit = $production->matierePremiere->nom;
                $numeroOrdre = $production->ordreProduction->numero;
                $matierePremiereProduiteId = $production->id;
                $marchandiseProduiteId = null;
                $ordreProductionId = $production->ordre_production_m_p_id;
            } else {
                $production = MarchandiseProduite::with(['ordreProduction', 'marchandise'])->findOrFail($productionId);
                $nomProduit = $production->marchandise->libelle;
                $numeroOrdre = $production->ordreProduction->numero;
                $matierePremiereProduiteId = null;
                $marchandiseProduiteId = $production->id;
                $ordreProductionId = $production->ordre_production_id;
            }

            // Utiliser le coût total tel qu'il est
            $coutTotal = $production->cout_total ?? 0;

            // Écriture 1: Débit 33 (En-cours de production) / Crédit 31 (Matières premières) ou 35 (Marchandises)
            $compteCredit = $typeProduction === 'mp' ? '31' : '35';
            $ecriture1 = new EcritureComptableProduction([
                'date_ecriture' => $production->date_production,
                'libelle' => 'Début production ' . $nomProduit,
                'description' => 'Mise en production - Ordre: ' . $numeroOrdre,
                'matiere_premiere_produite_id' => $matierePremiereProduiteId,
                'marchandise_produite_id' => $marchandiseProduiteId,
                'ordre_production_m_p_id' => $ordreProductionId,
                'compte_debit' => '33', // En-cours de production
                'compte_credit' => $compteCredit,
                'montant_debit' => $coutTotal,
                'montant_credit' => $coutTotal,
                'montant_ht' => $coutTotal,
                'montant_tva' => 0,
                'montant_ttc' => $coutTotal,
                'type_ecriture' => 'debut_production',
                'type_production' => $typeProduction,
                'notes' => 'Génération automatique lors de la finalisation de production'
            ]);

            $ecriture1->numero_ecriture = $ecriture1->genererNumero();
            $ecriture1->responsable_id = Auth::id();
            $ecriture1->save();

            // Écriture 2: Débit 31 (Matières premières) ou 35 (Marchandises) / Crédit 33 (En-cours de production)
            $ecriture2 = new EcritureComptableProduction([
                'date_ecriture' => $production->date_production,
                'libelle' => 'Fin production ' . $nomProduit,
                'description' => 'Production terminée - Ordre: ' . $numeroOrdre,
                'matiere_premiere_produite_id' => $matierePremiereProduiteId,
                'marchandise_produite_id' => $marchandiseProduiteId,
                'ordre_production_m_p_id' => $ordreProductionId,
                'compte_debit' => $compteCredit,
                'compte_credit' => '33', // En-cours de production
                'montant_debit' => $coutTotal,
                'montant_credit' => $coutTotal,
                'montant_ht' => $coutTotal,
                'montant_tva' => 0,
                'montant_ttc' => $coutTotal,
                'type_ecriture' => 'fin_production',
                'type_production' => $typeProduction,
                'notes' => 'Génération automatique lors de la finalisation de production'
            ]);

            $ecriture2->numero_ecriture = $ecriture2->genererNumero();
            $ecriture2->responsable_id = Auth::id();
            $ecriture2->save();

            DB::commit();

            return response()->json([
                'message' => 'Écritures comptables générées avec succès',
                'ecritures' => [$ecriture1, $ecriture2]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la génération des écritures comptables: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la génération des écritures comptables'], 500);
        }
    }

    public function statistiques(Request $request)
    {
        try {
            $query = EcritureComptableProduction::query();

            // Filtre par type de production (par défaut, filtrer par le type demandé)
            $typeProduction = $request->get('type_production', 'mp');
            $query->where('type_production', $typeProduction);

            // Filtres de date
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            $stats = [
                'total_ecritures' => $query->count(),
                'total_debit' => $query->sum('montant_debit'),
                'total_credit' => $query->sum('montant_credit'),
                'total_ht' => $query->sum('montant_ht'),
                'total_tva' => $query->sum('montant_tva'),
                'total_ttc' => $query->sum('montant_ttc'),
                'ecritures_validees' => $query->where('statut', 'validé')->count(),
                'ecritures_brouillons' => $query->where('statut', 'brouillon')->count(),
                'ecritures_annulees' => $query->where('statut', 'annulé')->count(),
            ];

            // Statistiques par type d'écriture
            $stats_par_type = $query->selectRaw('type_ecriture, COUNT(*) as nb_ecritures, SUM(montant_debit) as total_debit, SUM(montant_credit) as total_credit')
                ->groupBy('type_ecriture')
                ->get();

            return response()->json([
                'statistiques_generales' => $stats,
                'statistiques_par_type' => $stats_par_type
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    // Méthodes spécifiques pour les Matières Premières
    public function indexMP(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);
            $query->where('type_production', 'mp');

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('compte_debit')) {
                $query->where('compte_debit', 'like', '%' . $request->compte_debit . '%');
            }

            if ($request->has('numero_ecriture')) {
                $query->where('numero_ecriture', 'like', '%' . $request->numero_ecriture . '%');
            }

            // Tri
            $sortBy = $request->get('sort_by', 'date_ecriture');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $ecritures = $query->paginate(20);

            return response()->json($ecritures);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des écritures comptables MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la récupération des écritures comptables'], 500);
        }
    }

    public function showMP($id)
    {
        try {
            $ecriture = EcritureComptableProduction::with([
                'matierePremiereProduite.matierePremiere',
                'ordreProduction',
                'responsable'
            ])->where('type_production', 'mp')->findOrFail($id);

            return response()->json($ecriture);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'écriture comptable MP: ' . $e->getMessage());
            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }
    }

    public function validerMP($id)
    {
        try {
            $ecriture = EcritureComptableProduction::where('type_production', 'mp')->findOrFail($id);

            if (!$ecriture->peutEtreValidee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être validée'], 422);
            }

            DB::beginTransaction();

            $ecriture->valider();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable validée avec succès',
                'ecriture' => $ecriture
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'écriture comptable MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la validation de l\'écriture comptable'], 500);
        }
    }

    public function annulerMP($id)
    {
        try {
            $ecriture = EcritureComptableProduction::where('type_production', 'mp')->findOrFail($id);

            if (!$ecriture->peutEtreAnnulee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être annulée'], 422);
            }

            DB::beginTransaction();

            $ecriture->annuler();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable annulée avec succès',
                'ecriture' => $ecriture
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'écriture comptable MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'annulation de l\'écriture comptable'], 500);
        }
    }

    public function statistiquesMP(Request $request)
    {
        try {
            $query = EcritureComptableProduction::where('type_production', 'mp');

            // Filtres de date
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            $stats = [
                'total_ecritures' => $query->count(),
                'total_debit' => $query->sum('montant_debit'),
                'total_credit' => $query->sum('montant_credit'),
                'total_ht' => $query->sum('montant_ht'),
                'total_tva' => $query->sum('montant_tva'),
                'total_ttc' => $query->sum('montant_ttc'),
                'ecritures_validees' => $query->where('statut', 'validé')->count(),
                'ecritures_brouillons' => $query->where('statut', 'brouillon')->count(),
                'ecritures_annulees' => $query->where('statut', 'annulé')->count(),
            ];

            // Statistiques par type d'écriture
            $stats_par_type = $query->selectRaw('type_ecriture, COUNT(*) as nb_ecritures, SUM(montant_debit) as total_debit, SUM(montant_credit) as total_credit')
                ->groupBy('type_ecriture')
                ->get();

            return response()->json([
                'statistiques_generales' => $stats,
                'statistiques_par_type' => $stats_par_type
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    public function exportMP(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);
            $query->where('type_production', 'mp');

            // Appliquer les mêmes filtres que indexMP()
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            $ecritures = $query->get();

            $filename = 'ecritures_comptables_production_mp_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];

            $callback = function () use ($ecritures) {
                $file = fopen('php://output', 'w');

                // En-têtes
                fputcsv($file, [
                    'Numéro',
                    'Date',
                    'Libellé',
                    'Type',
                    'Compte débit',
                    'Compte crédit',
                    'Montant débit',
                    'Montant crédit',
                    'Montant HT',
                    'Montant TVA',
                    'Montant TTC',
                    'Statut',
                    'Matière première',
                    'Ordre production',
                    'Responsable'
                ]);

                // Données
                foreach ($ecritures as $ecriture) {
                    fputcsv($file, [
                        $ecriture->numero_ecriture,
                        $ecriture->date_ecriture,
                        $ecriture->libelle,
                        $ecriture->type_ecriture_label,
                        $ecriture->compte_debit,
                        $ecriture->compte_credit,
                        $ecriture->montant_debit,
                        $ecriture->montant_credit,
                        $ecriture->montant_ht,
                        $ecriture->montant_tva,
                        $ecriture->montant_ttc,
                        $ecriture->statut_label,
                        $ecriture->matierePremiereProduite->matierePremiere->nom ?? '-',
                        $ecriture->ordreProduction->numero ?? '-',
                        $ecriture->responsable->name ?? '-'
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des écritures comptables MP: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }

    // Méthodes spécifiques pour les Marchandises
    public function indexMarchandise(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['marchandiseProduite.marchandise', 'ordreProduction', 'responsable']);
            $query->where('type_production', 'marchandise');

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('compte_debit')) {
                $query->where('compte_debit', 'like', '%' . $request->compte_debit . '%');
            }

            if ($request->has('numero_ecriture')) {
                $query->where('numero_ecriture', 'like', '%' . $request->numero_ecriture . '%');
            }

            // Tri
            $sortBy = $request->get('sort_by', 'date_ecriture');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $ecritures = $query->paginate(20);

            return response()->json($ecritures);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des écritures comptables Marchandise: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la récupération des écritures comptables'], 500);
        }
    }

    public function showMarchandise($id)
    {
        try {
            $ecriture = EcritureComptableProduction::with([
                'marchandiseProduite.marchandise',
                'ordreProduction',
                'responsable'
            ])->where('type_production', 'marchandise')->findOrFail($id);

            return response()->json($ecriture);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'écriture comptable Marchandise: ' . $e->getMessage());
            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }
    }

    public function validerMarchandise($id)
    {
        try {
            $ecriture = EcritureComptableProduction::where('type_production', 'marchandise')->findOrFail($id);

            if (!$ecriture->peutEtreValidee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être validée'], 422);
            }

            DB::beginTransaction();

            $ecriture->valider();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable validée avec succès',
                'ecriture' => $ecriture
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'écriture comptable Marchandise: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de la validation de l\'écriture comptable'], 500);
        }
    }

    public function annulerMarchandise($id)
    {
        try {
            $ecriture = EcritureComptableProduction::where('type_production', 'marchandise')->findOrFail($id);

            if (!$ecriture->peutEtreAnnulee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être annulée'], 422);
            }

            DB::beginTransaction();

            $ecriture->annuler();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable annulée avec succès',
                'ecriture' => $ecriture
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'écriture comptable Marchandise: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'annulation de l\'écriture comptable'], 500);
        }
    }

    public function statistiquesMarchandise(Request $request)
    {
        try {
            $query = EcritureComptableProduction::where('type_production', 'marchandise');

            // Filtres de date
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            $stats = [
                'total_ecritures' => $query->count(),
                'total_debit' => $query->sum('montant_debit'),
                'total_credit' => $query->sum('montant_credit'),
                'total_ht' => $query->sum('montant_ht'),
                'total_tva' => $query->sum('montant_tva'),
                'total_ttc' => $query->sum('montant_ttc'),
                'ecritures_validees' => $query->where('statut', 'validé')->count(),
                'ecritures_brouillons' => $query->where('statut', 'brouillon')->count(),
                'ecritures_annulees' => $query->where('statut', 'annulé')->count(),
            ];

            // Statistiques par type d'écriture
            $stats_par_type = $query->selectRaw('type_ecriture, COUNT(*) as nb_ecritures, SUM(montant_debit) as total_debit, SUM(montant_credit) as total_credit')
                ->groupBy('type_ecriture')
                ->get();

            return response()->json([
                'statistiques_generales' => $stats,
                'statistiques_par_type' => $stats_par_type
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques Marchandise: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    public function exportMarchandise(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['marchandiseProduite.marchandise', 'ordreProduction', 'responsable']);
            $query->where('type_production', 'marchandise');

            // Appliquer les mêmes filtres que indexMarchandise()
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            $ecritures = $query->get();

            $filename = 'ecritures_comptables_production_marchandise_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];

            $callback = function () use ($ecritures) {
                $file = fopen('php://output', 'w');

                // En-têtes
                fputcsv($file, [
                    'Numéro',
                    'Date',
                    'Libellé',
                    'Type',
                    'Compte débit',
                    'Compte crédit',
                    'Montant débit',
                    'Montant crédit',
                    'Montant HT',
                    'Montant TVA',
                    'Montant TTC',
                    'Statut',
                    'Marchandise',
                    'Ordre production',
                    'Responsable'
                ]);

                // Données
                foreach ($ecritures as $ecriture) {
                    fputcsv($file, [
                        $ecriture->numero_ecriture,
                        $ecriture->date_ecriture,
                        $ecriture->libelle,
                        $ecriture->type_ecriture_label,
                        $ecriture->compte_debit,
                        $ecriture->compte_credit,
                        $ecriture->montant_debit,
                        $ecriture->montant_credit,
                        $ecriture->montant_ht,
                        $ecriture->montant_tva,
                        $ecriture->montant_ttc,
                        $ecriture->statut_label,
                        $ecriture->marchandiseProduite->marchandise->nom ?? '-',
                        $ecriture->ordreProduction->numero ?? '-',
                        $ecriture->responsable->name ?? '-'
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des écritures comptables Marchandise: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }

    public function export(Request $request)
    {
        try {
            // Filtre par type de production (par défaut, filtrer par le type demandé)
            $typeProduction = $request->get('type_production', 'mp');

            // Charger les relations appropriées selon le type de production
            if ($typeProduction === 'mp') {
                $query = EcritureComptableProduction::with(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);
            } else {
                $query = EcritureComptableProduction::with(['marchandiseProduite.marchandise', 'ordreProduction', 'responsable']);
            }

            $query->where('type_production', $typeProduction);

            // Appliquer les mêmes filtres que index()
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            $ecritures = $query->get();

            $filename = 'ecritures_comptables_production_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];

            $callback = function () use ($ecritures) {
                $file = fopen('php://output', 'w');

                // En-têtes CSV
                fputcsv($file, [
                    'Numéro Écriture',
                    'Date Écriture',
                    'Libellé',
                    'Type Écriture',
                    'Compte Débit',
                    'Compte Crédit',
                    'Montant Débit',
                    'Montant Crédit',
                    'Montant HT',
                    'Montant TVA',
                    'Montant TTC',
                    'Statut',
                    'Matière Première',
                    'Ordre Production',
                    'Responsable',
                    'Notes'
                ]);

                // Données
                foreach ($ecritures as $ecriture) {
                    fputcsv($file, [
                        $ecriture->numero_ecriture,
                        $ecriture->date_ecriture->format('d/m/Y'),
                        $ecriture->libelle,
                        $ecriture->type_ecriture_label,
                        $ecriture->compte_debit,
                        $ecriture->compte_credit,
                        $ecriture->montant_debit,
                        $ecriture->montant_credit,
                        $ecriture->montant_ht,
                        $ecriture->montant_tva,
                        $ecriture->montant_ttc,
                        $ecriture->statut_label,
                        $ecriture->matierePremiereProduite->matierePremiere->nom ?? '',
                        $ecriture->ordreProduction->numero ?? '',
                        $ecriture->responsable->name ?? '',
                        $ecriture->notes
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des écritures comptables: ' . $e->getMessage());
            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }
}
