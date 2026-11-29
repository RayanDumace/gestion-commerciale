<?php

namespace App\Http\Controllers;

use App\Models\BonCommande;
use App\Models\Commercial;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\Proforma;
use App\Services\PerformanceVentesService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DashboardCommercialController extends Controller
{
    public function __construct(
        private readonly PerformanceVentesService $performanceVentes,
    ) {}

    /**
     * Données du tableau de bord du commercial connecté.
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();

        if ($user === null) {
            return response()->json(['error' => 'Authentification requise.'], 401);
        }

        if ($user->user_type !== 'commercial' || ! ($user->authenticatable instanceof Commercial)) {
            return response()->json([
                'error' => 'Accès refusé. Vous devez être un commercial pour accéder à ces données.',
            ], 403);
        }

        /** @var Commercial $commercial */
        $commercial = $user->authenticatable;

        $rapportMois = $this->performanceVentes->rapport(
            'commercial',
            $commercial->id,
            ['periode' => 'mois'],
        );
        $rapportAnnee = $this->performanceVentes->rapport(
            'commercial',
            $commercial->id,
            ['periode' => 'annee'],
        );
        $pipeline = $this->pipeline($commercial);
        $documentsRecents = $this->documentsRecents($commercial);

        return response()->json([
            'commercial' => $this->commercialInfo($commercial),
            'statistiques' => $this->statistiques($commercial, $rapportMois, $rapportAnnee, $pipeline),
            'proformas' => $documentsRecents,
            'factures' => $rapportAnnee['factures'],
            'commissions' => $this->commissions($rapportMois),
            'objectifs' => $this->objectifs($commercial, $rapportMois, $rapportAnnee),
            'topClients' => $this->topClients($rapportAnnee),
            'graphique' => $this->graphique($commercial),
            'classement' => $this->classement($commercial),
            'pipeline' => $pipeline,
            'sources' => $this->repartitionSources($rapportMois),
            'encaissement' => $this->encaissement($rapportMois),
            'periode' => [
                'mois' => $rapportMois['periode'],
                'annee' => $rapportAnnee['periode'],
            ],
            'documents_recents' => $documentsRecents,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function commercialInfo(Commercial $commercial): array
    {
        return [
            'id' => $commercial->id,
            'code' => $commercial->code,
            'nom' => $commercial->nom,
            'prenom' => $commercial->prenom,
            'nom_complet' => $commercial->nom_complet,
            'initiales' => $this->initiales($commercial),
            'email' => $commercial->email,
            'telephone' => $commercial->telephone,
            'poste' => $commercial->poste ?: 'Commercial',
            'departement' => $commercial->departement,
            'zone_geographique' => $commercial->zone_geographique,
            'date_embauche' => $commercial->date_embauche?->format('Y-m-d'),
            'anciennete' => $commercial->anciennete,
            'statut' => $commercial->statut,
            'statut_label' => $commercial->statut_label,
        ];
    }

    /**
     * @param  array<string, mixed>  $rapportMois
     * @param  array<string, mixed>  $rapportAnnee
     * @param  array<string, mixed>  $pipeline
     * @return array<string, mixed>
     */
    private function statistiques(
        Commercial $commercial,
        array $rapportMois,
        array $rapportAnnee,
        array $pipeline,
    ): array {
        $comptages = $this->compterDocuments($commercial);
        $clientsFactures = collect($rapportAnnee['factures'])
            ->pluck('client_uuid')
            ->filter()
            ->unique();
        $clientsPipeline = collect($pipeline['tous'])
            ->pluck('client_uuid')
            ->filter()
            ->unique();
        $nombreClients = $clientsFactures->merge($clientsPipeline)->unique()->count();

        $totalDocs = $comptages['proformas_total']
            + $comptages['bons_commande_total']
            + $rapportAnnee['statistiques']['total_ventes'];
        $documentsMois = $comptages['proformas_mois']
            + $comptages['bons_commande_mois']
            + $rapportMois['statistiques']['total_ventes'];
        $documentsValides = $comptages['proformas_validees']
            + $comptages['bons_commande_valides']
            + $rapportAnnee['statistiques']['total_ventes'];

        return [
            'total_documents' => $totalDocs,
            'documents_mois' => $documentsMois,
            'documents_valides' => $documentsValides,
            'documents_confirmes' => $comptages['documents_confirmes'],
            'documents_en_attente' => $comptages['documents_en_attente'],
            'ca_mois' => $rapportMois['statistiques']['total_ca'],
            'ca_annuel' => $rapportAnnee['statistiques']['total_ca'],
            'nombre_clients' => $nombreClients,
            'taux_conversion' => $comptages['taux_conversion'],
            'documents_convertis' => $comptages['documents_convertis'],
            'factures_mois' => $rapportMois['statistiques']['total_ventes'],
            'total_factures' => $rapportAnnee['statistiques']['total_ventes'],
            'ca_encaisse_mois' => $rapportMois['statistiques']['encaisse'],
            'creances_mois' => $rapportMois['statistiques']['en_creance'],
            'panier_moyen' => $rapportAnnee['statistiques']['moyenne_vente'],
        ];
    }

    /**
     * @param  array<string, mixed>  $rapportMois
     * @return array<string, mixed>
     */
    private function commissions(array $rapportMois): array
    {
        $commissions = $rapportMois['commissions'];

        return [
            'taux_commission_base' => $commissions['taux_base'],
            'taux_commission_supplementaire' => $commissions['taux_supplementaire'],
            'taux_commission_totale' => $commissions['taux_base'] + $commissions['taux_supplementaire'],
            'ca_mois' => $commissions['ca_total'],
            'commission_base' => $commissions['commission_base'],
            'commission_supplementaire' => $commissions['commission_supplementaire'],
            'commission_totale' => $commissions['commission_totale'],
            'ca_total' => $commissions['ca_total'],
            'base' => $commissions['base'],
            'supplementaire' => $commissions['supplementaire'],
            'totale' => $commissions['totale'],
            'realisation_objectif' => $commissions['realisation_objectif'],
            'palier' => $rapportMois['palier'],
        ];
    }

    /**
     * @param  array<string, mixed>  $rapportMois
     * @param  array<string, mixed>  $rapportAnnee
     * @return array<string, mixed>
     */
    private function objectifs(Commercial $commercial, array $rapportMois, array $rapportAnnee): array
    {
        $objectifMensuel = round((float) ($commercial->objectif_mensuel ?? 0), 2);
        $objectifAnnuel = round((float) ($commercial->objectif_annuel ?? 0), 2);
        $caMois = $rapportMois['statistiques']['total_ca'];
        $caAnnuel = $rapportAnnee['statistiques']['total_ca'];

        return [
            'objectif_mensuel' => $objectifMensuel,
            'objectif_annuel' => $objectifAnnuel,
            'ca_mois' => $caMois,
            'ca_annuel' => $caAnnuel,
            'realisation_mensuelle' => $rapportMois['statistiques']['realisation_objectif'],
            'realisation_annuelle' => $rapportAnnee['statistiques']['realisation_objectif'],
            'reste_objectif_mensuel' => round(max(0, $objectifMensuel - $caMois), 2),
            'reste_objectif_annuel' => round(max(0, $objectifAnnuel - $caAnnuel), 2),
            'objectif_periode' => $rapportMois['statistiques']['objectif'],
            'objectif_defini' => $rapportMois['statistiques']['objectif_defini'],
            'palier' => $rapportMois['palier'],
        ];
    }

    /**
     * @param  array<string, mixed>  $rapportAnnee
     * @return array<int, array<string, mixed>>
     */
    private function topClients(array $rapportAnnee): array
    {
        return collect($rapportAnnee['top_clients'])
            ->map(fn (array $client, int $index): array => [
                'rang' => $index + 1,
                'client' => $client['client_nom'],
                'client_nom' => $client['client_nom'],
                'total_ca' => $client['ca_total'],
                'ca_total' => $client['ca_total'],
                'nombre_ventes' => $client['nombre_ventes'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $rapportMois
     * @return array<int, array<string, mixed>>
     */
    private function repartitionSources(array $rapportMois): array
    {
        $totalCa = (float) $rapportMois['statistiques']['total_ca'];

        return collect($rapportMois['factures'])
            ->groupBy('source_label')
            ->map(fn (Collection $lignes, string $libelle): array => [
                'libelle' => $libelle,
                'source' => $lignes->first()['source'],
                'ca_ttc' => round((float) $lignes->sum('total_ttc'), 2),
                'nombre_factures' => $lignes->count(),
                'part_du_ca' => $totalCa > 0
                    ? round(((float) $lignes->sum('total_ttc') / $totalCa) * 100, 1)
                    : 0.0,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $rapportMois
     * @return array<string, mixed>
     */
    private function encaissement(array $rapportMois): array
    {
        $statistiques = $rapportMois['statistiques'];

        return [
            'encaisse' => $statistiques['encaisse'],
            'acompte' => $statistiques['acompte'],
            'avance' => $statistiques['avance'],
            'paiements' => round(
                (float) $statistiques['encaisse'] - (float) $statistiques['acompte'] - (float) $statistiques['avance'],
                2,
            ),
            'avoirs' => $statistiques['avoirs'],
            'en_creance' => $statistiques['en_creance'],
            'factures_soldees' => $statistiques['factures_soldees'],
            'taux_encaissement' => $statistiques['total_ca'] > 0
                ? round(($statistiques['encaisse'] / $statistiques['total_ca']) * 100, 1)
                : 0.0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function classement(Commercial $commercial): array
    {
        $classement = $this->performanceVentes->performances('commercial', [
            'periode' => 'mois',
            'tri' => 'ca_total',
            'ordre' => 'desc',
        ]);
        $lignes = collect($classement['data']);
        $index = $lignes->search(fn (array $ligne): bool => (int) $ligne['id'] === (int) $commercial->id);
        $moi = $index === false ? null : $lignes->get($index);

        return [
            'rang' => $index === false ? null : $index + 1,
            'total' => $classement['total'],
            'periode' => $classement['periode'],
            'top' => $lignes->take(5)->values()->all(),
            'moi' => $moi,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pipeline(Commercial $commercial): array
    {
        $proformas = Proforma::query()
            ->with(['client', 'agence'])
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->whereIn('statut', ['validee', 'valide', 'validée', 'confirme', 'confirmee', 'confirmée'])
            ->whereNull('bon_commande_uuid')
            ->where(function ($query): void {
                $query->where(function ($facture): void {
                    $facture->whereNull('facture_uuid')->orWhere('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', 0));
                })->where(function ($converti): void {
                    $converti->whereNull('converti')->orWhere('converti', false);
                });
            })
            ->orderByDesc('date_proforma')
            ->get()
            ->map(fn (Proforma $proforma): array => [
                'id' => $proforma->id,
                'code_facture' => $proforma->code_proforma ?: ('PR-'.$proforma->id),
                'client' => $this->nomClient($proforma),
                'client_id' => $proforma->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $proforma->client_id),
                'date_facture' => $proforma->date_proforma?->format('Y-m-d'),
                'total_ttc' => $this->montantDocument($proforma),
                'statut' => $proforma->statut,
                'statut_label' => $this->statutLabel($proforma->statut),
                'type_document' => 'proforma',
                'agence' => $proforma->agence?->libelle,
            ]);

        $bonsCommande = BonCommande::query()
            ->with(['client', 'agence'])
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->whereIn('statut', ['validee', 'valide', 'validée', 'confirme', 'confirmee', 'confirmée'])
            ->where(function ($query): void {
                $query->where(function ($facture): void {
                    $facture->whereNull('facture_uuid')->orWhere('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', 0));
                })->where(function ($converti): void {
                    $converti->whereNull('converti')->orWhere('converti', false);
                });
            })
            ->orderByDesc('date_bon_commande')
            ->get()
            ->map(fn (BonCommande $bonCommande): array => [
                'id' => $bonCommande->id,
                'code_facture' => $bonCommande->code_bon_commande ?: ('BC-'.$bonCommande->id),
                'client' => $this->nomClient($bonCommande),
                'client_id' => $bonCommande->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $bonCommande->client_id),
                'date_facture' => $bonCommande->date_bon_commande?->format('Y-m-d'),
                'total_ttc' => $this->montantDocument($bonCommande),
                'statut' => $bonCommande->statut,
                'statut_label' => $this->statutLabel($bonCommande->statut),
                'type_document' => 'bon_commande',
                'agence' => $bonCommande->agence?->libelle,
            ]);

        $tous = $proformas->concat($bonsCommande)
            ->sortByDesc('date_facture')
            ->values();

        return [
            'proformas' => $proformas->take(6)->values()->all(),
            'bons_commandes' => $bonsCommande->take(6)->values()->all(),
            'tous' => $tous->all(),
            'total' => $tous->count(),
            'ca_proformas' => round((float) $proformas->sum('total_ttc'), 2),
            'ca_bons_commandes' => round((float) $bonsCommande->sum('total_ttc'), 2),
            'ca_total' => round((float) $tous->sum('total_ttc'), 2),
        ];
    }

    /**
     * Documents récents, y compris les factures issues des bordereaux de livraison.
     *
     * @return array<int, array<string, mixed>>
     */
    private function documentsRecents(Commercial $commercial): array
    {
        $directes = FactureVenteDirect::query()
            ->with(['client', 'agence'])
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->orderByDesc('date_facture')
            ->limit(8)
            ->get()
            ->map(fn (FactureVenteDirect $facture): array => [
                'id' => $facture->id,
                'code_facture' => $facture->code_facture ?: ('FV-'.$facture->id),
                'client' => $this->nomClient($facture),
                'date_facture' => $facture->date_facture?->format('Y-m-d'),
                'total_ttc' => $this->montantDocument($facture),
                'statut' => $facture->statut,
                'statut_label' => $this->statutLabel($facture->statut),
                'type_document' => $facture->type_document === 'bon_livraison' ? 'bon_livraison' : 'facture',
                'source' => 'vente_directe',
                'agence' => $facture->agence?->libelle,
            ]);

        $converties = Facture::query()
            ->with(['client', 'agence'])
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->whereNotNull('source_bordereau_uuid')
            ->orderByDesc('date_facture')
            ->limit(8)
            ->get()
            ->map(fn (Facture $facture): array => [
                'id' => $facture->id,
                'code_facture' => $facture->code_facture ?: ('FC-'.$facture->id),
                'client' => $this->nomClient($facture),
                'date_facture' => $facture->date_facture?->format('Y-m-d'),
                'total_ttc' => $this->montantDocument($facture),
                'statut' => $facture->statut,
                'statut_label' => $this->statutLabel($facture->statut),
                'type_document' => 'facture_convertie',
                'source' => 'conversion_bordereau',
                'agence' => $facture->agence?->libelle,
            ]);

        $proformas = Proforma::query()
            ->with(['client', 'agence'])
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->orderByDesc('date_proforma')
            ->limit(5)
            ->get()
            ->map(fn (Proforma $proforma): array => [
                'id' => $proforma->id,
                'code_facture' => $proforma->code_proforma ?: ('PR-'.$proforma->id),
                'client' => $this->nomClient($proforma),
                'date_facture' => $proforma->date_proforma?->format('Y-m-d'),
                'total_ttc' => $this->montantDocument($proforma),
                'statut' => $proforma->statut,
                'statut_label' => $this->statutLabel($proforma->statut),
                'type_document' => 'proforma',
                'source' => 'proforma',
                'agence' => $proforma->agence?->libelle,
            ]);

        $bonsCommande = BonCommande::query()
            ->with(['client', 'agence'])
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->orderByDesc('date_bon_commande')
            ->limit(5)
            ->get()
            ->map(fn (BonCommande $bonCommande): array => [
                'id' => $bonCommande->id,
                'code_facture' => $bonCommande->code_bon_commande ?: ('BC-'.$bonCommande->id),
                'client' => $this->nomClient($bonCommande),
                'date_facture' => $bonCommande->date_bon_commande?->format('Y-m-d'),
                'total_ttc' => $this->montantDocument($bonCommande),
                'statut' => $bonCommande->statut,
                'statut_label' => $this->statutLabel($bonCommande->statut),
                'type_document' => 'bon_commande',
                'source' => 'bon_commande',
                'agence' => $bonCommande->agence?->libelle,
            ]);

        return $directes
            ->concat($converties)
            ->concat($proformas)
            ->concat($bonsCommande)
            ->sortByDesc('date_facture')
            ->take(12)
            ->values()
            ->all();
    }

    /**
     * Évolution mensuelle des ventes facturées des deux sources.
     *
     * @return array<int, array<string, mixed>>
     */
    private function graphique(Commercial $commercial): array
    {
        $debut = now()->subMonths(11)->startOfMonth();
        $fin = now()->endOfMonth();
        $ventes = $this->performanceVentes->collecterVentes(
            $debut,
            $fin,
            'commercial',
            $commercial->id,
        );
        $proformasParMois = Proforma::query()
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->whereBetween('date_proforma', [$debut, $fin])
            ->get(['date_proforma'])
            ->groupBy(fn (Proforma $proforma): string => Carbon::parse($proforma->date_proforma)->format('Y-m'));

        $points = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i)->startOfMonth();
            $cle = $date->format('Y-m');
            $lignes = $ventes->filter(
                fn (array $vente): bool => $vente['date_facture'] !== null
                    && Carbon::parse($vente['date_facture'])->format('Y-m') === $cle,
            );
            $libelle = $date->locale('fr')->isoFormat('MMM YYYY');
            $ca = round((float) $lignes->sum('total_ttc'), 2);

            $points[] = [
                'mois' => $libelle,
                'libelle' => $libelle,
                'ca' => $ca,
                'ca_ttc' => $ca,
                'nb_factures' => $lignes->count(),
                'nb_proformas' => $proformasParMois->get($cle, collect())->count(),
                'encaissements' => round((float) $lignes->sum('encaisse'), 2),
                'creances' => round((float) $lignes->sum('en_creance'), 2),
            ];
        }

        return $points;
    }

    /**
     * @return array<string, int|float>
     */
    private function compterDocuments(Commercial $commercial): array
    {
        $maintenant = Carbon::now();
        $debutMois = $maintenant->copy()->startOfMonth();
        $debutAnnee = $maintenant->copy()->startOfYear();

        $proformas = Proforma::query()->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id));
        $bonsCommande = BonCommande::query()
            ->where('commercial_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial->id))
            ->whereNull('proforma_uuid');

        $proformasTotal = (clone $proformas)->count();
        $bonsCommandeTotal = (clone $bonsCommande)->count();
        $proformasConvertis = (clone $proformas)
            ->where(function ($query): void {
                $query->where('converti', true)
                    ->orWhereNotNull('facture_uuid')
                    ->orWhereNotNull('bon_commande_uuid');
            })
            ->count();
        $bonsCommandeConvertis = (clone $bonsCommande)
            ->where(function ($query): void {
                $query->where('converti', true)->orWhereNotNull('facture_uuid');
            })
            ->count();
        $totalConvertis = $proformasConvertis + $bonsCommandeConvertis;
        $totalDocuments = $proformasTotal + $bonsCommandeTotal;
        $tauxConversion = $totalDocuments > 0
            ? round(($totalConvertis / $totalDocuments) * 100, 2)
            : 0.0;

        return [
            'proformas_total' => $proformasTotal,
            'bons_commande_total' => $bonsCommandeTotal,
            'proformas_mois' => (clone $proformas)->where('date_proforma', '>=', $debutMois)->count(),
            'bons_commande_mois' => (clone $bonsCommande)->where('date_bon_commande', '>=', $debutMois)->count(),
            'proformas_validees' => (clone $proformas)->whereIn('statut', ['validee', 'valide', 'validée'])->count(),
            'bons_commande_valides' => (clone $bonsCommande)->whereIn('statut', ['validee', 'valide', 'validée'])->count(),
            'documents_confirmes' => (clone $proformas)->whereIn('statut', ['confirme', 'confirmee', 'confirmée'])->count()
                + (clone $bonsCommande)->whereIn('statut', ['confirme', 'confirmee', 'confirmée'])->count(),
            'documents_en_attente' => (clone $proformas)->whereIn('statut', ['en_attente', 'brouillon'])->count()
                + (clone $bonsCommande)->whereIn('statut', ['en_attente', 'brouillon'])->count(),
            'documents_convertis' => $totalConvertis,
            'taux_conversion' => $tauxConversion,
            'annee' => $debutAnnee->year,
        ];
    }

    /**
     * Détail d'un document du commercial connecté.
     */
    public function showDocument(Request $request, int|string $id): JsonResponse
    {
        $user = Auth::user();

        if ($user === null) {
            return response()->json(['error' => 'Authentification requise.'], 401);
        }

        if (! ($user->authenticatable instanceof Commercial)) {
            return response()->json(['error' => 'Accès refusé.'], 403);
        }

        /** @var Commercial $commercial */
        $commercial = $user->authenticatable;
        $documentTrouve = $this->trouverDocument($id, $request->query('type'));

        if ($documentTrouve === null) {
            return response()->json(['error' => 'Document non trouvé.'], 404);
        }

        [$document, $typeDocument] = $documentTrouve;

        if ($document->commercial_id !== null && (int) $document->commercial_id !== (int) $commercial->id) {
            return response()->json(['error' => 'Accès refusé à ce document.'], 403);
        }

        $dateDocument = match ($typeDocument) {
            'proforma' => $document->date_proforma?->format('d/m/Y'),
            'bon_commande' => $document->date_bon_commande?->format('d/m/Y'),
            default => $document->date_facture?->format('d/m/Y'),
        };
        $codeDocument = match ($typeDocument) {
            'proforma' => $document->code_proforma ?: ('PR-'.$document->id),
            'bon_commande' => $document->code_bon_commande ?: ('BC-'.$document->id),
            default => $document->code_facture ?: ('F-'.$document->id),
        };

        return response()->json([
            'id' => $document->id,
            'code_facture' => $codeDocument,
            'type_document' => $typeDocument,
            'date_facture' => $dateDocument,
            'statut' => $document->statut,
            'statut_label' => $this->statutLabel($document->statut),
            'converti' => (bool) ($document->converti ?? ($typeDocument === 'facture_convertie')),
            'source_label' => $typeDocument === 'facture_convertie' ? 'Conversion de bordereau' : 'Vente directe',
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
            'lignes' => $this->formaterLignes($document->lignes ?? collect()),
        ]);
    }

    /**
     * @return array{0: \Illuminate\Database\Eloquent\Model, 1: string}|null
     */
    private function trouverDocument(int|string $id, mixed $type): ?array
    {
        $relations = ['client', 'lignes.article', 'agence', 'commercial', 'vendeur'];

        if ($type === null || $type === 'proforma') {
            $document = Proforma::with($relations)->find($id);

            if ($document !== null) {
                return [$document, 'proforma'];
            }
        }

        if ($type === null || $type === 'bon_commande') {
            $document = BonCommande::with($relations)->find($id);

            if ($document !== null) {
                return [$document, 'bon_commande'];
            }
        }

        if ($type === null || in_array($type, ['facture', 'facture_vente_direct'], true)) {
            $document = FactureVenteDirect::with($relations)->find($id);

            if ($document !== null) {
                return [$document, $document->type_document === 'bon_livraison' ? 'bon_livraison' : 'facture'];
            }
        }

        if ($type === null || in_array($type, ['facture_convertie', 'conversion_bordereau', 'facture_normale'], true)) {
            $document = Facture::with($relations)
                ->whereNotNull('source_bordereau_uuid')
                ->find($id);

            if ($document !== null) {
                return [$document, 'facture_convertie'];
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function formaterLignes(mixed $lignes): array
    {
        if (! $lignes instanceof Collection) {
            $lignes = collect($lignes);
        }

        return $lignes->map(fn ($ligne): array => [
            'id' => $ligne->id,
            'designation' => $ligne->designation ?? $ligne->nom ?? $ligne->article?->nom ?? 'N/A',
            'quantite' => (float) ($ligne->quantite ?? 0),
            'prix_vente_ht' => (float) ($ligne->prix_vente_ht ?? 0),
            'total_ligne_ht' => (float) ($ligne->total_ligne_ht
                ?? ((float) ($ligne->quantite ?? 0) * (float) ($ligne->prix_vente_ht ?? 0))),
            'tva' => (float) ($ligne->tva ?? $ligne->taux_tva ?? 0),
            'article' => $ligne->article ? [
                'id' => $ligne->article->id,
                'code' => $ligne->article->code ?? null,
                'nom' => $ligne->article->nom ?? null,
                'designation' => $ligne->article->nom ?? null,
            ] : null,
        ])->all();
    }

    private function initiales(Commercial $commercial): string
    {
        $prenom = trim((string) ($commercial->prenom ?? ''));
        $nom = trim((string) ($commercial->nom ?? ''));
        $initiales = mb_strtoupper(mb_substr($prenom, 0, 1).mb_substr($nom, 0, 1));

        return $initiales !== '' ? $initiales : 'CO';
    }

    private function nomClient(mixed $document): string
    {
        $nom = $document->client?->nom ?? null;
        $detail = $document->client_detail ?? null;
        $acheteur = $document->acheteur ?? null;

        return $nom ?: $detail ?: $acheteur ?: 'Client inconnu';
    }

    private function montantDocument(mixed $document): float
    {
        return round((float) ($document->total_ttc ?: $document->montant_ttc ?: 0), 2);
    }

    private function statutLabel(mixed $statut): string
    {
        return match ($statut) {
            'validee', 'valide', 'validée' => 'Validé',
            'confirme', 'confirmee', 'confirmée' => 'Confirmé',
            'en_attente', 'brouillon' => 'En attente',
            'annule', 'annulee', 'annulée' => 'Annulé',
            default => (string) $statut,
        };
    }
}
