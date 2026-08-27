<?php

namespace App\Http\Controllers;

use App\Services\CommissionService;
use App\Models\Vendeur;
use App\Models\Commercial;
use App\Models\ParametreSociete;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CommissionController extends Controller
{
    protected $commissionService;

    public function __construct(CommissionService $commissionService)
    {
        $this->commissionService = $commissionService;
    }

    /**
     * Calculer les commissions d'un vendeur
     */
    public function calculerCommissionsVendeur(Request $request, Vendeur $vendeur): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $commissions = $this->commissionService->calculerCommissionsVendeur($vendeur, $dateDebut, $dateFin);

        return response()->json([
            'vendeur' => $vendeur->load('agence'),
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'commissions' => $commissions
        ]);
    }

    /**
     * Calculer les commissions d'un commercial
     */
    public function calculerCommissionsCommercial(Request $request, Commercial $commercial): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $commissions = $this->commissionService->calculerCommissionsCommercial($commercial, $dateDebut, $dateFin);

        return response()->json([
            'commercial' => $commercial,
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'commissions' => $commissions
        ]);
    }

    /**
     * Calculer les commissions de tous les vendeurs
     */
    public function calculerCommissionsTousVendeurs(Request $request): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $commissions = $this->commissionService->calculerCommissionsTousVendeurs($dateDebut, $dateFin);

        return response()->json([
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'commissions' => $commissions
        ]);
    }

    /**
     * Calculer les commissions de tous les commerciaux
     */
    public function calculerCommissionsTousCommerciaux(Request $request): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $commissions = $this->commissionService->calculerCommissionsTousCommerciaux($dateDebut, $dateFin);

        return response()->json([
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'commissions' => $commissions
        ]);
    }

    /**
     * Calculer les commissions avec bonus de performance
     */
    public function calculerCommissionsAvecBonus(Request $request, Vendeur $vendeur): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());
        $seuilBonus = $request->get('seuil_bonus', 120);

        $commissions = $this->commissionService->calculerCommissionsAvecBonus($vendeur, $dateDebut, $dateFin, $seuilBonus);

        return response()->json([
            'vendeur' => $vendeur->load('agence'),
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'seuil_bonus' => $seuilBonus,
            'commissions' => $commissions
        ]);
    }

    /**
     * Générer un rapport de commissions détaillé
     */
    public function genererRapportCommissions(Request $request): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $rapport = $this->commissionService->genererRapportCommissions($dateDebut, $dateFin);

        return response()->json($rapport);
    }

    /**
     * Calculer les commissions par agence
     */
    public function commissionsParAgence(Request $request): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $commissions = $this->commissionService->calculerCommissionsParAgence($dateDebut, $dateFin);

        return response()->json([
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'commissions_par_agence' => $commissions
        ]);
    }

    /**
     * Calculer les commissions par zone géographique
     */
    public function commissionsParZone(Request $request): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $commissions = $this->commissionService->calculerCommissionsParZone($dateDebut, $dateFin);

        return response()->json([
            'periode' => [
                'debut' => $dateDebut->format('Y-m-d'),
                'fin' => $dateFin->format('Y-m-d')
            ],
            'commissions_par_zone' => $commissions
        ]);
    }

    /**
     * Exporter le rapport de commissions en PDF
     */
    public function exporterRapportPDF(Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $rapport = $this->commissionService->genererRapportCommissions($dateDebut, $dateFin);
        
        // Récupérer les informations de l'entreprise
        $entreprise = ParametreSociete::first();

        $html = view('exports.commissions-pdf', compact('rapport', 'entreprise'))->render();
        $filename = 'rapport_commissions_' . $dateDebut->format('Y-m') . '.pdf';

        return response($html)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Exporter le rapport de commissions en CSV
     */
    public function exporterRapportCSV(Request $request)
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $rapport = $this->commissionService->genererRapportCommissions($dateDebut, $dateFin);

        $filename = 'rapport_commissions_' . $dateDebut->format('Y-m') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($rapport) {
            $file = fopen('php://output', 'w');

            // En-têtes
            fputcsv($file, [
                'Type',
                'Nom',
                'Agence',
                'CA Total',
                'Commission Base',
                'Commission Supplémentaire',
                'Commission Totale',
                'Réalisation Objectif'
            ]);

            // Vendeurs
            foreach ($rapport['vendeurs'] as $vendeur) {
                fputcsv($file, [
                    'Vendeur',
                    $vendeur['vendeur_nom'],
                    $vendeur['agence'],
                    $vendeur['commissions']['ca_total'],
                    $vendeur['commissions']['commission_base'],
                    $vendeur['commissions']['commission_supplementaire'],
                    $vendeur['commissions']['commission_totale'],
                    'N/A'
                ]);
            }

            // Commerciaux
            foreach ($rapport['commerciaux'] as $commercial) {
                fputcsv($file, [
                    'Commercial',
                    $commercial['commercial_nom'],
                    'N/A',
                    $commercial['commissions']['ca_total'],
                    $commercial['commissions']['commission_base'],
                    $commercial['commissions']['commission_supplementaire'],
                    $commercial['commissions']['commission_totale'],
                    'N/A'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Obtenir les statistiques globales des commissions
     */
    public function statistiquesGlobales(Request $request): JsonResponse
    {
        $dateDebut = $request->get('date_debut', now()->startOfMonth());
        $dateFin = $request->get('date_fin', now()->endOfMonth());

        $rapport = $this->commissionService->genererRapportCommissions($dateDebut, $dateFin);

        $totalCA = collect($rapport['vendeurs'])->sum('commissions.ca_total') +
            collect($rapport['commerciaux'])->sum('commissions.ca_total');

        $moyenneCommissionVendeur = count($rapport['vendeurs']) > 0 ?
            collect($rapport['vendeurs'])->avg('commissions.commission_totale') : 0;

        $moyenneCommissionCommercial = count($rapport['commerciaux']) > 0 ?
            collect($rapport['commerciaux'])->avg('commissions.commission_totale') : 0;

        return response()->json([
            'periode' => $rapport['periode'],
            'statistiques' => [
                'total_ca' => round($totalCA, 2),
                'total_commissions' => $rapport['resume']['total_commissions'],
                'moyenne_commission_vendeur' => round($moyenneCommissionVendeur, 2),
                'moyenne_commission_commercial' => round($moyenneCommissionCommercial, 2),
                'nombre_vendeurs' => $rapport['resume']['nombre_vendeurs'],
                'nombre_commerciaux' => $rapport['resume']['nombre_commerciaux']
            ]
        ]);
    }
}
