<?php

namespace App\Http\Controllers;

use App\Models\Commercial;
use App\Models\FactureVenteDirect;
use App\Models\Proforma;
use App\Models\BonCommande;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardCommercialController extends Controller
{
    /**
     * Récupérer toutes les données du tableau de bord du commercial connecté
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Vérifier que l'utilisateur est bien un commercial
        if ($user->user_type !== 'commercial') {
            return response()->json([
                'error' => 'Accès refusé. Vous devez être un commercial pour accéder à ces données.'
            ], 403);
        }

        // Récupérer le commercial lié à l'utilisateur
        $commercial = $user->authenticatable;

        if (!$commercial) {
            return response()->json([
                'error' => 'Commercial non trouvé.'
            ], 404);
        }

        // Récupérer toutes les données du tableau de bord
        $data = [
            'commercial' => $this->getCommercialInfo($commercial),
            'statistiques' => $this->getStatistiques($commercial),
            'proformas' => $this->getProformas($commercial),
            'factures' => $this->getFactures($commercial),
            'commissions' => $this->getCommissions($commercial),
            'objectifs' => $this->getObjectifs($commercial),
            'topClients' => $this->getTopClients($commercial),
            'graphique' => $this->getGraphiquePerformance($commercial),
        ];

        return response()->json($data);
    }

    /**
     * Récupérer les informations du commercial
     */
    private function getCommercialInfo($commercial)
    {
        return [
            'id' => $commercial->id,
            'code' => $commercial->code,
            'nom' => $commercial->nom,
            'prenom' => $commercial->prenom,
            'nom_complet' => $commercial->nom_complet,
            'email' => $commercial->email,
            'telephone' => $commercial->telephone,
            'poste' => $commercial->poste,
            'departement' => $commercial->departement,
            'zone_geographique' => $commercial->zone_geographique,
            'date_embauche' => $commercial->date_embauche?->format('Y-m-d'),
            'anciennete' => $commercial->anciennete,
            'statut' => $commercial->statut,
        ];
    }

    /**
     * Récupérer les statistiques globales du commercial
     */
    private function getStatistiques($commercial)
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfYear = $now->copy()->startOfYear();

        // Nombre total de documents créés (tous types confondus)
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        $totalFactures = FactureVenteDirect::where('commercial_id', $commercial->id)->count();
        $totalProformas = Proforma::where('commercial_id', $commercial->id)->count();
        $totalBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->count();
        $totalDocuments = $totalFactures + $totalProformas + $totalBonsCommande;

        // Nombre de documents ce mois (tous types)
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        $documentsMoisFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('date_facture', '>=', $startOfMonth)
            ->count();
        $documentsMoisProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('date_proforma', '>=', $startOfMonth)
            ->count();
        $documentsMoisBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->where('date_bon_commande', '>=', $startOfMonth)
            ->count();
        $documentsMois = $documentsMoisFactures + $documentsMoisProformas + $documentsMoisBonsCommande;

        // Documents validés (tous types) - uniquement 'valide' ou 'validee', PAS 'confirme'
        // Les bons de commande créés à partir d'un proforma sont aussi comptés car ils remplacent le proforma dans l'affichage
        $documentsValidesFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->count();
        $documentsValidesProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('statut', 'validee')
            ->whereNull('bon_commande_id') // Exclure les proformas convertis en bon de commande
            ->count();
        // Uniquement 'valide' ou 'validee', PAS 'confirme' (les confirmés sont une catégorie séparée)
        $documentsValidesBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereIn('statut', ['valide', 'validee'])
            ->count();
        $documentsValides = $documentsValidesFactures + $documentsValidesProformas + $documentsValidesBonsCommande;

        // Documents confirmés (tous types) - uniquement le statut 'confirme'
        $documentsConfirmesFactures = 0; // Les factures n'ont pas de statut 'confirme'
        $documentsConfirmesProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('statut', 'confirme')
            ->whereNull('bon_commande_id') // Exclure les proformas convertis en bon de commande
            ->count();
        // Inclure TOUS les bons de commande avec statut 'confirme' (avec ou sans proforma_id)
        $documentsConfirmesBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->where('statut', 'confirme')
            ->count();
        $documentsConfirmes = $documentsConfirmesFactures + $documentsConfirmesProformas + $documentsConfirmesBonsCommande;

        // Documents en attente (brouillon + en_attente) - tous types
        // Les documents 'confirme' ne sont PAS en attente, ils sont dans la catégorie "confirmés"
        $documentsEnAttenteFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->whereIn('statut', ['en_attente', 'brouillon'])
            ->count();
        $documentsEnAttenteProformas = Proforma::where('commercial_id', $commercial->id)
            ->whereIn('statut', ['en_attente', 'brouillon'])
            ->whereNull('bon_commande_id') // Exclure les proformas convertis en bon de commande
            ->count();
        $documentsEnAttenteBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereIn('statut', ['en_attente', 'brouillon'])
            ->count();
        $documentsEnAttente = $documentsEnAttenteFactures + $documentsEnAttenteProformas + $documentsEnAttenteBonsCommande;

        // Chiffre d'affaires mensuel (sur documents validés - tous types)
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        // Les bons de commande "confirme" ne sont pas inclus dans le CA car aucune facture n'a été émise
        $caMoisFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->where('date_facture', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMoisProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('statut', 'validee')
            ->where('date_proforma', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMoisBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->whereIn('statut', ['valide', 'validee'])
            ->where('date_bon_commande', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMois = $caMoisFactures + $caMoisProformas + $caMoisBonsCommande;

        // Chiffre d'affaires annuel (sur documents validés - tous types)
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        // Les bons de commande "confirme" ne sont pas inclus dans le CA car aucune facture n'a été émise
        $caAnnuelFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->where('date_facture', '>=', $startOfYear)
            ->sum('total_ttc');
        $caAnnuelProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('statut', 'validee')
            ->where('date_proforma', '>=', $startOfYear)
            ->sum('total_ttc');
        $caAnnuelBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->whereIn('statut', ['valide', 'validee'])
            ->where('date_bon_commande', '>=', $startOfYear)
            ->sum('total_ttc');
        $caAnnuel = $caAnnuelFactures + $caAnnuelProformas + $caAnnuelBonsCommande;

        // Nombre de clients uniques (tous types de documents)
        $clientsFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->distinct('client_id')
            ->whereNotNull('client_id')
            ->pluck('client_id');
        $clientsProformas = Proforma::where('commercial_id', $commercial->id)
            ->distinct('client_id')
            ->whereNotNull('client_id')
            ->pluck('client_id');
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        $clientsBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->distinct('client_id')
            ->whereNotNull('client_id')
            ->pluck('client_id');
        $nombreClients = $clientsFactures->merge($clientsProformas)->merge($clientsBonsCommande)->unique()->count();

        // Taux de conversion (documents convertis / total) - tous types
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        $documentsConvertisFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('converti', true)
            ->count();
        $documentsConvertisProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('converti', true)
            ->count();
        $documentsConvertisBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->where('converti', true)
            ->count();
        $documentsConvertis = $documentsConvertisFactures + $documentsConvertisProformas + $documentsConvertisBonsCommande;

        $tauxConversion = $totalDocuments > 0
            ? round(($documentsConvertis / $totalDocuments) * 100, 2)
            : 0;

        // Nombre de factures du mois pour l'affichage
        $facturesMois = $documentsMoisFactures;
        $totalFactures = $documentsValidesFactures;

        return [
            'total_documents' => $totalDocuments,
            'documents_mois' => $documentsMois,
            'documents_valides' => $documentsValides,
            'documents_confirmes' => $documentsConfirmes,
            'documents_en_attente' => $documentsEnAttente,
            'ca_mois' => round($caMois, 2),
            'ca_annuel' => round($caAnnuel, 2),
            'nombre_clients' => $nombreClients,
            'taux_conversion' => $tauxConversion,
            'documents_convertis' => $documentsConvertis,
            'factures_mois' => $facturesMois,
            'total_factures' => $totalFactures,
        ];
    }

    /**
     * Récupérer tous les documents du commercial (sans distinction de type)
     */
    private function getProformas($commercial)
    {
        $documents = collect();

        // Récupérer les proformas qui n'ont PAS été convertis en bon de commande
        $proformas = Proforma::where('commercial_id', $commercial->id)
            ->whereNull('bon_commande_id')
            ->with(['client', 'agence'])
            ->orderBy('date_proforma', 'desc')
            ->take(20)
            ->get()
            ->map(function ($document) {
                return [
                    'id' => $document->id,
                    'code_facture' => $document->code_proforma ?? $document->code_facture ?? 'PR-' . $document->id,
                    'client' => $document->client ? $document->client->nom : ($document->client_detail ?? $document->acheteur),
                    'date_facture' => $document->date_proforma?->format('Y-m-d'),
                    'total_ttc' => round($document->total_ttc ?? $document->montant_ttc ?? 0, 2),
                    'statut' => $document->statut,
                    'type_document' => 'proforma',
                    'converti' => (strtolower($document->converti) === 'oui' || $document->converti == 1 || $document->converti === true) ? 'Oui' : 'Non',
                    'agence' => $document->agence ? $document->agence->libelle : null,
                ];
            });

        // Récupérer les bons de commande créés directement (sans proforma)
        $bonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->with(['client', 'agence'])
            ->orderBy('date_bon_commande', 'desc')
            ->take(20)
            ->get()
            ->map(function ($document) {
                return [
                    'id' => $document->id,
                    'code_facture' => $document->code_bon_commande ?? 'BC-' . $document->id,
                    'client' => $document->client ? $document->client->nom : ($document->client_detail ?? $document->acheteur),
                    'date_facture' => $document->date_bon_commande?->format('Y-m-d'),
                    'total_ttc' => round($document->total_ttc ?? $document->montant_ttc ?? 0, 2),
                    'statut' => $document->statut,
                    'type_document' => 'bon_commande',
                    'converti' => (strtolower($document->converti) === 'oui' || $document->converti == 1 || $document->converti === true) ? 'Oui' : 'Non',
                    'agence' => $document->agence ? $document->agence->libelle : null,
                    'provenance_proforma' => false,
                ];
            });

        // Récupérer les bons de commande créés à partir d'un proforma (pour les afficher à la place du proforma)
        $bonsCommandeFromProforma = BonCommande::where('commercial_id', $commercial->id)
            ->whereNotNull('proforma_id')
            ->with(['client', 'agence', 'proforma'])
            ->orderBy('date_bon_commande', 'desc')
            ->take(20)
            ->get()
            ->map(function ($document) {
                $proformaCode = $document->proforma ? ($document->proforma->code_proforma ?? 'PR-' . $document->proforma->id) : null;
                return [
                    'id' => $document->id,
                    'code_facture' => $document->code_bon_commande ?? 'BC-' . $document->id,
                    'client' => $document->client ? $document->client->nom : ($document->client_detail ?? $document->acheteur),
                    'date_facture' => $document->date_bon_commande?->format('Y-m-d'),
                    'total_ttc' => round($document->total_ttc ?? $document->montant_ttc ?? 0, 2),
                    'statut' => $document->statut,
                    'type_document' => 'bon_commande',
                    'converti' => (strtolower($document->converti) === 'oui' || $document->converti == 1 || $document->converti === true) ? 'Oui' : 'Non',
                    'agence' => $document->agence ? $document->agence->libelle : null,
                    'provenance_proforma' => true,
                    'proforma_code' => $proformaCode,
                    'proforma_id' => $document->proforma_id,
                ];
            });

        // Récupérer les factures
        $factures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->with(['client', 'agence'])
            ->orderBy('date_facture', 'desc')
            ->take(20)
            ->get()
            ->map(function ($document) {
                return [
                    'id' => $document->id,
                    'code_facture' => $document->code_facture,
                    'client' => $document->client ? $document->client->nom : $document->acheteur,
                    'date_facture' => $document->date_facture?->format('Y-m-d'),
                    'total_ttc' => round($document->total_ttc, 2),
                    'statut' => $document->statut,
                    'type_document' => $document->type_document ?? 'facture',
                    'converti' => (strtolower($document->converti) === 'oui' || $document->converti == 1 || $document->converti === true) ? 'Oui' : 'Non',
                    'agence' => $document->agence ? $document->agence->libelle : null,
                ];
            });

        // Fusionner, trier par date et prendre les 20 plus récents
        // Les bons de commande provenant de proformas remplacent les proformas convertis
        return $documents->merge($proformas)->merge($bonsCommande)->merge($bonsCommandeFromProforma)->merge($factures)
            ->sortByDesc('date_facture')
            ->take(20)
            ->values();
    }

    /**
     * Récupérer les factures validées du commercial
     */
    private function getFactures($commercial)
    {
        return FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->with(['client', 'agence'])
            ->orderBy('date_facture', 'desc')
            ->take(20)
            ->get()
            ->map(function ($facture) {
                return [
                    'id' => $facture->id,
                    'code_facture' => $facture->code_facture,
                    'client' => $facture->client ? $facture->client->nom : $facture->acheteur,
                    'date_facture' => $facture->date_facture?->format('Y-m-d'),
                    'total_ttc' => round($facture->total_ttc, 2),
                    'statut' => $facture->statut,
                    'type_document' => $facture->type_document,
                    'agence' => $facture->agence ? $facture->agence->libelle : null,
                ];
            });
    }

    /**
     * Récupérer les informations de commissions
     */
    private function getCommissions($commercial)
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();

        // CA du mois pour calculer les commissions (tous documents validés - tous types)
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        // Les bons de commande "confirme" ne sont pas inclus dans le CA car aucune facture n'a été émise
        $caMoisFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->where('date_facture', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMoisProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('statut', 'validee')
            ->where('date_proforma', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMoisBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->whereIn('statut', ['valide', 'validee'])
            ->where('date_bon_commande', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMois = $caMoisFactures + $caMoisProformas + $caMoisBonsCommande;

        // Calculer les commissions
        $commissionBase = ($caMois * $commercial->commission_base) / 100;
        $commissionSupplementaire = ($caMois * $commercial->commission_supplementaire) / 100;
        $commissionTotale = $commissionBase + $commissionSupplementaire;

        return [
            'taux_commission_base' => $commercial->commission_base,
            'taux_commission_supplementaire' => $commercial->commission_supplementaire,
            'taux_commission_totale' => $commercial->commission_base + $commercial->commission_supplementaire,
            'ca_mois' => round($caMois, 2),
            'commission_base' => round($commissionBase, 2),
            'commission_supplementaire' => round($commissionSupplementaire, 2),
            'commission_totale' => round($commissionTotale, 2),
        ];
    }

    /**
     * Récupérer les informations d'objectifs
     */
    private function getObjectifs($commercial)
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfYear = $now->copy()->startOfYear();

        // CA du mois (tous documents validés - tous types)
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        // Les bons de commande "confirme" ne sont pas inclus dans le CA car aucune facture n'a été émise
        $caMoisFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->where('date_facture', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMoisProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('statut', 'validee')
            ->where('date_proforma', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMoisBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->whereIn('statut', ['valide', 'validee'])
            ->where('date_bon_commande', '>=', $startOfMonth)
            ->sum('total_ttc');
        $caMois = $caMoisFactures + $caMoisProformas + $caMoisBonsCommande;

        // CA annuel (tous documents validés - tous types)
        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        // Les bons de commande "confirme" ne sont pas inclus dans le CA car aucune facture n'a été émise
        $caAnnuelFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->where('date_facture', '>=', $startOfYear)
            ->sum('total_ttc');
        $caAnnuelProformas = Proforma::where('commercial_id', $commercial->id)
            ->where('statut', 'validee')
            ->where('date_proforma', '>=', $startOfYear)
            ->sum('total_ttc');
        $caAnnuelBonsCommande = BonCommande::where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->whereIn('statut', ['valide', 'validee'])
            ->where('date_bon_commande', '>=', $startOfYear)
            ->sum('total_ttc');
        $caAnnuel = $caAnnuelFactures + $caAnnuelProformas + $caAnnuelBonsCommande;

        // Calcul des pourcentages de réalisation
        $realisationMensuelle = $commercial->objectif_mensuel > 0
            ? round(($caMois / $commercial->objectif_mensuel) * 100, 2)
            : 0;

        $realisationAnnuelle = $commercial->objectif_annuel > 0
            ? round(($caAnnuel / $commercial->objectif_annuel) * 100, 2)
            : 0;

        return [
            'objectif_mensuel' => round($commercial->objectif_mensuel, 2),
            'objectif_annuel' => round($commercial->objectif_annuel, 2),
            'ca_mois' => round($caMois, 2),
            'ca_annuel' => round($caAnnuel, 2),
            'realisation_mensuelle' => $realisationMensuelle,
            'realisation_annuelle' => $realisationAnnuelle,
            'reste_objectif_mensuel' => round(max(0, $commercial->objectif_mensuel - $caMois), 2),
            'reste_objectif_annuel' => round(max(0, $commercial->objectif_annuel - $caAnnuel), 2),
        ];
    }

    /**
     * Récupérer le top clients du commercial
     */
    private function getTopClients($commercial)
    {
        // Récupérer les données de toutes les sources
        $factures = FactureVenteDirect::select(
                'client_id',
                'client_detail',
                DB::raw('SUM(total_ttc) as total_ca'),
                DB::raw('COUNT(*) as nombre_ventes')
            )
            ->where('commercial_id', $commercial->id)
            ->where('statut', 'validée')
            ->whereNotNull('client_id')
            ->groupBy('client_id', 'client_detail')
            ->get();

        $proformas = Proforma::select(
                'client_id',
                'client_detail',
                DB::raw('SUM(COALESCE(total_ttc, montant_ttc, 0)) as total_ca'),
                DB::raw('COUNT(*) as nombre_ventes')
            )
            ->where('commercial_id', $commercial->id)
            ->where('statut', 'validee')
            ->whereNotNull('client_id')
            ->groupBy('client_id', 'client_detail')
            ->get();

        // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
        // Les bons de commande "confirme" ne sont pas inclus dans le CA car aucune facture n'a été émise
        $bonsCommande = BonCommande::select(
                'client_id',
                'client_detail',
                DB::raw('SUM(COALESCE(total_ttc, montant_ttc, 0)) as total_ca'),
                DB::raw('COUNT(*) as nombre_ventes')
            )
            ->where('commercial_id', $commercial->id)
            ->whereNull('proforma_id')
            ->whereIn('statut', ['valide', 'validee'])
            ->whereNotNull('client_id')
            ->groupBy('client_id', 'client_detail')
            ->get();

        // Fusionner et agréger par client
        $clientsData = [];
        foreach ($factures as $item) {
            $clientId = $item->client_id ?? 'null_' . ($item->client_detail ?? 'inconnu');
            if (!isset($clientsData[$clientId])) {
                $clientsData[$clientId] = [
                    'client_id' => $item->client_id,
                    'client_detail' => $item->client_detail,
                    'total_ca' => 0,
                    'nombre_ventes' => 0,
                ];
            }
            $clientsData[$clientId]['total_ca'] += $item->total_ca;
            $clientsData[$clientId]['nombre_ventes'] += $item->nombre_ventes;
        }

        foreach ($proformas as $item) {
            $clientId = $item->client_id ?? 'null_' . ($item->client_detail ?? 'inconnu');
            if (!isset($clientsData[$clientId])) {
                $clientsData[$clientId] = [
                    'client_id' => $item->client_id,
                    'client_detail' => $item->client_detail,
                    'total_ca' => 0,
                    'nombre_ventes' => 0,
                ];
            }
            $clientsData[$clientId]['total_ca'] += $item->total_ca ?? 0;
            $clientsData[$clientId]['nombre_ventes'] += $item->nombre_ventes;
        }

        foreach ($bonsCommande as $item) {
            $clientId = $item->client_id ?? 'null_' . ($item->client_detail ?? 'inconnu');
            if (!isset($clientsData[$clientId])) {
                $clientsData[$clientId] = [
                    'client_id' => $item->client_id,
                    'client_detail' => $item->client_detail,
                    'total_ca' => 0,
                    'nombre_ventes' => 0,
                ];
            }
            $clientsData[$clientId]['total_ca'] += $item->total_ca ?? 0;
            $clientsData[$clientId]['nombre_ventes'] += $item->nombre_ventes;
        }

        // Charger les clients pour obtenir les noms
        $clientIds = collect($clientsData)->pluck('client_id')->filter()->unique();
        $clients = Client::whereIn('id', $clientIds)->get()->keyBy('id');

        // Transformer en collection et trier
        return collect($clientsData)
            ->map(function ($item, $index) use ($clients) {
                $client = isset($item['client_id']) && $clients->has($item['client_id'])
                    ? $clients->get($item['client_id'])
                    : null;
                $nomClient = $client ? $client->nom : ($item['client_detail'] ?? 'Client inconnu');

                return [
                    'client_id' => $item['client_id'],
                    'total_ca' => round($item['total_ca'], 2),
                    'nombre_ventes' => $item['nombre_ventes'],
                    'client' => $nomClient,
                ];
            })
            ->sortByDesc('total_ca')
            ->take(10)
            ->values()
            ->map(function ($item, $index) {
                return [
                    'rang' => $index + 1,
                    'client' => $item['client'],
                    'total_ca' => $item['total_ca'],
                    'nombre_ventes' => $item['nombre_ventes'],
                ];
            });
    }

    /**
     * Récupérer les données pour le graphique de performance (12 derniers mois)
     */
    private function getGraphiquePerformance($commercial)
    {
        $data = [];
        $now = Carbon::now();

        for ($i = 11; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $startOfMonth = $date->copy()->startOfMonth();
            $endOfMonth = $date->copy()->endOfMonth();

            // CA du mois (documents validés - tous types)
            // Exclure les bons de commande créés à partir d'un proforma pour éviter le double comptage
            // Les bons de commande "confirme" ne sont pas inclus dans le CA car aucune facture n'a été émise
            $caFactures = FactureVenteDirect::where('commercial_id', $commercial->id)
                ->where('statut', 'validée')
                ->whereBetween('date_facture', [$startOfMonth, $endOfMonth])
                ->sum('total_ttc');
            $caProformas = Proforma::where('commercial_id', $commercial->id)
                ->where('statut', 'validee')
                ->whereBetween('date_proforma', [$startOfMonth, $endOfMonth])
                ->sum('total_ttc');
            $caBonsCommande = BonCommande::where('commercial_id', $commercial->id)
                ->whereNull('proforma_id')
                ->whereIn('statut', ['valide', 'validee'])
                ->whereBetween('date_bon_commande', [$startOfMonth, $endOfMonth])
                ->sum('total_ttc');
            $ca = $caFactures + $caProformas + $caBonsCommande;

            // Nombre de documents validés (factures)
            $nbFacturesValides = FactureVenteDirect::where('commercial_id', $commercial->id)
                ->where('statut', 'validée')
                ->whereBetween('date_facture', [$startOfMonth, $endOfMonth])
                ->count();

            // Nombre de proformas validés
            $nbProformasValides = Proforma::where('commercial_id', $commercial->id)
                ->where('statut', 'validee')
                ->whereBetween('date_proforma', [$startOfMonth, $endOfMonth])
                ->count();

            // Nombre total de documents (pour proformas)
            $nbProformasTotal = Proforma::where('commercial_id', $commercial->id)
                ->whereBetween('date_proforma', [$startOfMonth, $endOfMonth])
                ->count();

            $data[] = [
                'mois' => $date->locale('fr')->isoFormat('MMM YYYY'),
                'ca' => round($ca, 2),
                'nb_factures' => $nbFacturesValides,
                'nb_proformas' => $nbProformasValides,
            ];
        }

        return $data;
    }

    /**
     * Récupérer les détails complets d'un document
     */
    public function showDocument($id, Request $request)
    {
        try {
            // Vérifier le type de document depuis la requête ou essayer de trouver dans toutes les tables
            $type = $request->get('type');
            
            $document = null;
            $typeDocument = null;

            // Essayer de trouver le document dans les différentes tables
            if ($type === 'proforma' || !$type) {
                $document = Proforma::with(['client', 'lignes.article', 'agence', 'commercial', 'vendeur'])
                    ->find($id);
                if ($document) {
                    $typeDocument = 'proforma';
                }
            }

            if (!$document && ($type === 'bon_commande' || !$type)) {
                $document = BonCommande::with(['client', 'lignes.article', 'agence', 'commercial', 'vendeur'])
                    ->find($id);
                if ($document) {
                    $typeDocument = 'bon_commande';
                }
            }

            if (!$document && ($type === 'facture' || !$type)) {
                $document = FactureVenteDirect::with(['client', 'lignes.article', 'agence', 'commercial', 'vendeur'])
                    ->find($id);
                if ($document) {
                    $typeDocument = $document->type_document ?? 'facture';
                }
            }

            if (!$document) {
                return response()->json([
                    'error' => 'Document non trouvé',
                ], 404);
            }

            // Déterminer la date selon le type
            $dateDocument = match($typeDocument) {
                'proforma' => $document->date_proforma?->format('d/m/Y'),
                'bon_commande' => $document->date_bon_commande?->format('d/m/Y'),
                default => $document->date_facture?->format('d/m/Y'),
            };

            // Déterminer le code selon le type
            $codeDocument = match($typeDocument) {
                'proforma' => $document->code_proforma ?? 'PR-' . $document->id,
                'bon_commande' => $document->code_bon_commande ?? 'BC-' . $document->id,
                default => $document->code_facture ?? 'F-' . $document->id,
            };

            return response()->json([
                'id' => $document->id,
                'code_facture' => $codeDocument,
                'type_document' => $typeDocument,
                'date_facture' => $dateDocument,
                'statut' => $document->statut,
                'converti' => $document->converti ? true : false,
                'acheteur' => $document->acheteur ?? null,
                'client_detail' => $document->client_detail ?? null,
                'client' => $document->client,
                'agence' => $document->agence,
                'commercial' => $document->commercial,
                'vendeur' => $document->vendeur,
                'montant_ht' => $document->montant_ht ?? $document->total_ht ?? 0,
                'total_ht' => $document->total_ht ?? $document->montant_ht ?? 0,
                'montant_tva' => $document->montant_tva ?? 0,
                'montant_precompte' => $document->montant_precompte ?? 0,
                'montant_ttc' => $document->montant_ttc ?? $document->total_ttc ?? 0,
                'total_ttc' => $document->total_ttc ?? $document->montant_ttc ?? 0,
                'remise' => $document->remise ?? 0,
                'tva' => $document->tva ?? 0,
                'precompte' => $document->precompte ?? 0,
                'mode_paiement' => $document->mode_paiement ?? null,
                'commentaire' => $document->commentaire ?? null,
                'lignes' => $document->lignes ? $document->lignes->map(function ($ligne) {
                    return [
                        'id' => $ligne->id,
                        'designation' => $ligne->designation ?? $ligne->article->nom ?? 'N/A',
                        'quantite' => $ligne->quantite,
                        'prix_vente_ht' => $ligne->prix_vente_ht ?? 0,
                        'total_ligne_ht' => ($ligne->quantite ?? 0) * ($ligne->prix_vente_ht ?? 0),
                        'tva' => $ligne->tva ?? 0,
                        'article' => $ligne->article ? [
                            'id' => $ligne->article->id,
                            'code' => $ligne->article->code ?? null,
                            'nom' => $ligne->article->nom ?? null,
                            'designation' => $ligne->article->nom ?? null,
                        ] : null,
                    ];
                }) : [],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Document non trouvé',
                'message' => $e->getMessage()
            ], 404);
        }
    }
}
