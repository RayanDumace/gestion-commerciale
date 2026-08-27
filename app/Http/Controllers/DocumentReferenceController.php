<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\FactureVenteDirect;
use App\Models\Facture;
use App\Models\Proforma;
use App\Models\BonCommande;

class DocumentReferenceController extends Controller
{
    /**
     * Rechercher des références de documents (factures, proformas, bons de commande)
     * pour l'auto-suggestion
     */
    public function search(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        $searchTerm = $request->input('q', '');
        $limit = $request->input('limit', 20);

        $suggestions = [];

        // Si le terme de recherche est vide, retourner les documents récents
        if (empty($searchTerm)) {
            $suggestions = $this->getRecentDocuments($limit);
        } else {
            // Rechercher dans toutes les tables de documents
            $suggestions = $this->searchInAllDocuments($searchTerm, $limit);
        }

        return response()->json($suggestions);
    }

    /**
     * Récupérer les documents récents (utilisé quand pas de recherche)
     */
    private function getRecentDocuments($limit = 20)
    {
        $documents = [];

        // Factures (nouvelle table)
        try {
            $factures = Facture::select('code_facture as reference', 'date_facture as date', 'montant_ttc', 'statut')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($facture) {
                    return [
                        'reference' => $facture->reference,
                        'libelle' => $facture->reference,
                        'type' => 'Facture',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($facture->date)) . 
                                       ' • Montant: ' . number_format($facture->montant_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $facture->statut,
                        'date' => $facture->date,
                        'montant' => $facture->montant_ttc,
                    ];
                });
            $documents = array_merge($documents, $factures->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Factures vente direct (ancienne table)
        try {
            $facturesVD = FactureVenteDirect::select('code_facture as reference', 'date_facture as date', 'montant_total_ttc', 'statut')
                ->where('type_document', 'facture')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($facture) {
                    return [
                        'reference' => $facture->reference,
                        'libelle' => $facture->reference,
                        'type' => 'Facture Vente',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($facture->date)) . 
                                       ' • Montant: ' . number_format($facture->montant_total_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $facture->statut,
                        'date' => $facture->date,
                        'montant' => $facture->montant_total_ttc,
                    ];
                });
            $documents = array_merge($documents, $facturesVD->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Proformas
        try {
            $proformas = Proforma::select('code_proforma as reference', 'date_proforma as date', 'montant_ttc', 'statut')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($proforma) {
                    return [
                        'reference' => $proforma->reference,
                        'libelle' => $proforma->reference,
                        'type' => 'Proforma',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($proforma->date)) . 
                                       ' • Montant: ' . number_format($proforma->montant_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $proforma->statut,
                        'date' => $proforma->date,
                        'montant' => $proforma->montant_ttc,
                    ];
                });
            $documents = array_merge($documents, $proformas->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Bons de commande
        try {
            $bonsCommande = BonCommande::select('code_bon_commande as reference', 'date_bon_commande as date', 'montant_ttc', 'statut')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($bon) {
                    return [
                        'reference' => $bon->reference,
                        'libelle' => $bon->reference,
                        'type' => 'Bon de commande',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($bon->date)) . 
                                       ' • Montant: ' . number_format($bon->montant_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $bon->statut,
                        'date' => $bon->date,
                        'montant' => $bon->montant_ttc,
                    ];
                });
            $documents = array_merge($documents, $bonsCommande->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Trier par date décroissante et limiter
        usort($documents, function ($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        return array_slice($documents, 0, $limit);
    }

    /**
     * Rechercher dans tous les types de documents
     */
    private function searchInAllDocuments($searchTerm, $limit = 20)
    {
        $documents = [];
        $searchPattern = '%' . $searchTerm . '%';

        // Rechercher dans les factures (nouvelle table)
        try {
            $factures = Facture::select('code_facture as reference', 'date_facture as date', 'montant_ttc', 'statut')
                ->where('code_facture', 'LIKE', $searchPattern)
                ->orderBy('date_facture', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($facture) {
                    return [
                        'reference' => $facture->reference,
                        'libelle' => $facture->reference,
                        'type' => 'Facture',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($facture->date)) . 
                                       ' • Montant: ' . number_format($facture->montant_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $facture->statut,
                        'date' => $facture->date,
                        'montant' => $facture->montant_ttc,
                    ];
                });
            $documents = array_merge($documents, $factures->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Rechercher dans les factures vente direct (ancienne table)
        try {
            $facturesVD = FactureVenteDirect::select('code_facture as reference', 'date_facture as date', 'montant_total_ttc', 'statut')
                ->where('type_document', 'facture')
                ->where('code_facture', 'LIKE', $searchPattern)
                ->orderBy('date_facture', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($facture) {
                    return [
                        'reference' => $facture->reference,
                        'libelle' => $facture->reference,
                        'type' => 'Facture Vente',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($facture->date)) . 
                                       ' • Montant: ' . number_format($facture->montant_total_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $facture->statut,
                        'date' => $facture->date,
                        'montant' => $facture->montant_total_ttc,
                    ];
                });
            $documents = array_merge($documents, $facturesVD->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Rechercher dans les proformas
        try {
            $proformas = Proforma::select('code_proforma as reference', 'date_proforma as date', 'montant_ttc', 'statut')
                ->where('code_proforma', 'LIKE', $searchPattern)
                ->orderBy('date_proforma', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($proforma) {
                    return [
                        'reference' => $proforma->reference,
                        'libelle' => $proforma->reference,
                        'type' => 'Proforma',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($proforma->date)) . 
                                       ' • Montant: ' . number_format($proforma->montant_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $proforma->statut,
                        'date' => $proforma->date,
                        'montant' => $proforma->montant_ttc,
                    ];
                });
            $documents = array_merge($documents, $proformas->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Rechercher dans les bons de commande
        try {
            $bonsCommande = BonCommande::select('code_bon_commande as reference', 'date_bon_commande as date', 'montant_ttc', 'statut')
                ->where('code_bon_commande', 'LIKE', $searchPattern)
                ->orderBy('date_bon_commande', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($bon) {
                    return [
                        'reference' => $bon->reference,
                        'libelle' => $bon->reference,
                        'type' => 'Bon de commande',
                        'description' => 'Date: ' . date('d/m/Y', strtotime($bon->date)) . 
                                       ' • Montant: ' . number_format($bon->montant_ttc, 0, ',', ' ') . ' FCFA' .
                                       ' • Statut: ' . $bon->statut,
                        'date' => $bon->date,
                        'montant' => $bon->montant_ttc,
                    ];
                });
            $documents = array_merge($documents, $bonsCommande->toArray());
        } catch (\Exception $e) {
            // Table peut ne pas exister
        }

        // Trier par pertinence (date décroissante) et limiter
        usort($documents, function ($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        return array_slice($documents, 0, $limit);
    }
}

