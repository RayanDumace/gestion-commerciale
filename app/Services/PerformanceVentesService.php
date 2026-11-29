<?php

namespace App\Services;

use App\Models\Commercial;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\Vendeur;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Unifie les ventes éligibles aux commissions :
 *  - factures de vente directe validées (type_document = facture) ;
 *  - factures issues d'une conversion de bordereau validées (source_bordereau_id non nul).
 *
 * L'assiette de commission reste le CA TTC facturé. Les encaissements, acomptes,
 * avances, avoirs et créances sont calculés pour l'information uniquement.
 */
class PerformanceVentesService
{
    public function __construct(
        private readonly CommissionCalculationService $commissionCalculator,
    ) {}

    /**
     * Résout une paire de dates avec les valeurs par défaut du mois courant.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resoudreDates(mixed $dateDebut = null, mixed $dateFin = null): array
    {
        $debut = $dateDebut ? Carbon::parse($dateDebut)->startOfDay() : now()->startOfMonth()->startOfDay();
        $fin = $dateFin ? Carbon::parse($dateFin)->endOfDay() : now()->endOfMonth()->endOfDay();

        if ($fin->lessThan($debut)) {
            return [$fin->copy()->startOfDay(), $debut->copy()->endOfDay()];
        }

        return [$debut, $fin];
    }

    /**
     * Normalise la période demandée par l'interface (mois, trimestre, année ou dates libres).
     *
     * @param  array<string, mixed>  $params
     * @return array{periode: string, date_debut: Carbon, date_fin: Carbon}
     */
    public function normaliserPeriode(array $params = []): array
    {
        $periode = $params['periode'] ?? null;
        $dateDebut = $params['date_debut'] ?? null;
        $dateFin = $params['date_fin'] ?? null;

        if ($periode === 'personnalise' || ($dateDebut && $dateFin && $periode === null)) {
            [$debut, $fin] = $this->resoudreDates($dateDebut, $dateFin);

            return ['periode' => 'personnalise', 'date_debut' => $debut, 'date_fin' => $fin];
        }

        $maintenant = now();

        if ($periode === 'trimestre') {
            return [
                'periode' => 'trimestre',
                'date_debut' => $maintenant->copy()->startOfQuarter(),
                'date_fin' => $maintenant->copy()->endOfQuarter(),
            ];
        }

        if ($periode === 'annee') {
            return [
                'periode' => 'annee',
                'date_debut' => $maintenant->copy()->startOfYear(),
                'date_fin' => $maintenant->copy()->endOfYear(),
            ];
        }

        return [
            'periode' => 'mois',
            'date_debut' => $maintenant->copy()->startOfMonth(),
            'date_fin' => $maintenant->copy()->endOfMonth(),
        ];
    }

    /**
     * Collecte les ventes validées des deux sources, éventuellement filtrées par agent.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function collecterVentes(
        Carbon $dateDebut,
        Carbon $dateFin,
        ?string $typeAgent = null,
        ?int $agentId = null,
    ): Collection {
        $ventesDirectes = FactureVenteDirect::query()
            ->with([
                'client',
                'paiements',
                'avoirsValides' => fn ($query) => $query->where(
                    fn ($avoir) => $avoir->whereNull('facture_type')->orWhere('facture_type', 'facture_vente_direct'),
                ),
            ])
            ->whereIn('statut', ['validee', 'validée'])
            ->where('type_document', 'facture')
            ->whereBetween('date_facture', [$dateDebut, $dateFin]);

        $ventesConverties = Facture::query()
            ->with([
                'client',
                'paiements',
                'avoirsValides' => fn ($query) => $query->where('facture_type', 'facture'),
            ])
            ->whereIn('statut', ['validee', 'validée'])
            ->whereNotNull('source_bordereau_uuid')
            ->whereBetween('date_facture', [$dateDebut, $dateFin]);

        if ($typeAgent !== null && $agentId !== null) {
            $referenceTable = $typeAgent === 'vendeur' ? 'vendeurs' : 'commerciaux';
            $colonne = UuidForeignKeyResolver::columnFor(
                'facture_vente_directs',
                $typeAgent === 'vendeur' ? 'vendeur_uuid' : 'commercial_uuid',
            );
            $valeur = str_ends_with($colonne, '_uuid')
                ? UuidForeignKeyResolver::uuidForId($referenceTable, $agentId)
                : $agentId;

            $ventesDirectes->where($colonne, $valeur);
            $ventesConverties->where($colonne, $valeur);
        }

        return $ventesDirectes->get()
            ->map(fn (FactureVenteDirect $facture): array => $this->normaliserVente($facture, 'vente_directe'))
            ->concat(
                $ventesConverties->get()->map(
                    fn (Facture $facture): array => $this->normaliserVente($facture, 'conversion_bordereau'),
                ),
            )
            ->sortByDesc('date_facture')
            ->values();
    }

    /**
     * Statistiques de ventes et d'encaissement d'une liste de factures unifiées.
     *
     * @param  Collection<int, array<string, mixed>>  $ventes
     * @return array<string, float|int>
     */
    public function statistiquesVentes(Collection $ventes): array
    {
        $nombreVentes = $ventes->count();
        $totalCa = (float) $ventes->sum('total_ttc');
        $soldées = $ventes->where('est_soldee', true);

        return [
            'total_ventes' => $nombreVentes,
            'total_ca' => round($totalCa, 2),
            'moyenne_vente' => $nombreVentes > 0 ? round($totalCa / $nombreVentes, 2) : 0.0,
            'factures_soldees' => $soldées->count(),
            'ca_solde' => round((float) $soldées->sum('total_ttc'), 2),
            'avance' => round((float) $ventes->sum('avance'), 2),
            'acompte' => round((float) $ventes->sum('acompte'), 2),
            'encaisse' => round((float) $ventes->sum('encaisse'), 2),
            'en_creance' => round((float) $ventes->sum('en_creance'), 2),
            'avoirs' => round((float) $ventes->sum('avoirs'), 2),
        ];
    }

    /**
     * Objectif applicable à la période demandée.
     */
    public function objectifPourPeriode(
        float $objectifMensuel,
        float $objectifAnnuel,
        string $periode,
        Carbon $dateDebut,
        Carbon $dateFin,
    ): float {
        $objectif = match ($periode) {
            'annee' => $objectifAnnuel > 0 ? $objectifAnnuel : $objectifMensuel * 12,
            'trimestre' => $objectifMensuel * 3,
            'personnalise' => $objectifMensuel * max(1, (int) round($dateDebut->diffInDays($dateFin) / 30)),
            default => $objectifMensuel,
        };

        return round((float) $objectif, 2);
    }

    /**
     * Rapport détaillé d'un commercial ou d'un vendeur.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function rapport(string $typeAgent, int $agentId, array $params = []): array
    {
        $periode = $this->normaliserPeriode($params);
        $ventes = $this->collecterVentes(
            $periode['date_debut'],
            $periode['date_fin'],
            $typeAgent,
            $agentId,
        );
        $statistiques = $this->statistiquesVentes($ventes);

        $agent = $typeAgent === 'vendeur'
            ? Vendeur::with('agence')->findOrFail($agentId)
            : Commercial::findOrFail($agentId);

        $objectif = $this->objectifPourPeriode(
            (float) $agent->objectif_mensuel,
            (float) $agent->objectif_annuel,
            $periode['periode'],
            $periode['date_debut'],
            $periode['date_fin'],
        );
        $realisation = $this->commissionCalculator->realisation($statistiques['total_ca'], $objectif);
        $commissions = $this->commissionCalculator->calculer(
            $statistiques['total_ca'],
            (float) $agent->commission_base,
            (float) $agent->commission_supplementaire,
        );

        $performanceQuotidienne = $ventes
            ->groupBy('date_facture')
            ->map(fn (Collection $lignes): array => [
                'nombre_ventes' => $lignes->count(),
                'ca_jour' => round((float) $lignes->sum('total_ttc'), 2),
            ]);

        $topClients = $ventes
            ->groupBy('client')
            ->map(fn (Collection $lignes): array => [
                'client_nom' => $lignes->first()['client'] ?? 'Client inconnu',
                'nombre_ventes' => $lignes->count(),
                'ca_total' => round((float) $lignes->sum('total_ttc'), 2),
            ])
            ->sortByDesc('ca_total')
            ->take(10)
            ->values();

        $statistiques['objectif'] = $objectif;
        $statistiques['objectif_defini'] = $objectif > 0;
        $statistiques['realisation_objectif'] = $realisation;

        $cleAgent = $typeAgent === 'vendeur' ? 'vendeur' : 'commercial';

        return [
            $cleAgent => $agent,
            'periode' => [
                'cle' => $periode['periode'],
                'debut' => $periode['date_debut']->format('Y-m-d'),
                'fin' => $periode['date_fin']->format('Y-m-d'),
            ],
            'statistiques' => $statistiques,
            'commissions' => [
                'base' => $commissions['commission_base'],
                'supplementaire' => $commissions['commission_supplementaire'],
                'totale' => $commissions['commission_totale'],
                'ca_total' => $commissions['ca_total'],
                'taux_base' => $commissions['taux_base'],
                'taux_supplementaire' => $commissions['taux_supplementaire'],
                'commission_base' => $commissions['commission_base'],
                'commission_supplementaire' => $commissions['commission_supplementaire'],
                'commission_totale' => $commissions['commission_totale'],
                'realisation_objectif' => $realisation,
            ],
            'palier' => $this->commissionCalculator->palier($realisation, $objectif),
            'performance_quotidienne' => $performanceQuotidienne->all(),
            'top_clients' => $topClients->all(),
            'factures' => $ventes->all(),
        ];
    }

    /**
     * Liste des performances de tous les commerciaux ou vendeurs pour une période.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function performances(string $typeAgent, array $params = []): array
    {
        $periode = $this->normaliserPeriode($params);
        $ventes = $this->collecterVentes($periode['date_debut'], $periode['date_fin']);
        $colonne = $typeAgent === 'vendeur' ? 'vendeur_uuid' : 'commercial_uuid';
        $ventesParAgent = $ventes->groupBy($colonne);

        $requete = $typeAgent === 'vendeur'
            ? Vendeur::with('agence')
            : Commercial::query();

        if (! empty($params['actifs'])) {
            $requete->actifs();
        }

        $lignes = $requete->get()->map(function ($agent) use ($ventesParAgent, $periode, $typeAgent): array {
            $ventesAgent = $ventesParAgent->get(UuidForeignKeyResolver::routeIdentifier($agent), collect());
            $statistiques = $this->statistiquesVentes($ventesAgent);
            $objectif = $this->objectifPourPeriode(
                (float) $agent->objectif_mensuel,
                (float) $agent->objectif_annuel,
                $periode['periode'],
                $periode['date_debut'],
                $periode['date_fin'],
            );
            $realisation = $this->commissionCalculator->realisation($statistiques['total_ca'], $objectif);
            $commissions = $this->commissionCalculator->calculer(
                $statistiques['total_ca'],
                (float) $agent->commission_base,
                (float) $agent->commission_supplementaire,
            );
            $palier = $this->commissionCalculator->palier($realisation, $objectif);

            return [
                'id' => $agent->id,
                'code' => $agent->code,
                'nom' => $agent->nom_complet,
                'statut' => $agent->statut,
                'agence' => $typeAgent === 'vendeur' ? ($agent->agence?->libelle ?? 'Non assignée') : null,
                'taux_base' => (float) $agent->commission_base,
                'taux_supplementaire' => (float) $agent->commission_supplementaire,
                'objectif' => $objectif,
                'objectif_defini' => $objectif > 0,
                'objectif_mensuel' => (float) $agent->objectif_mensuel,
                'objectif_annuel' => (float) $agent->objectif_annuel,
                'ca_total' => $statistiques['total_ca'],
                'ca_actuel' => (float) $agent->chiffre_affaires_actuel,
                'total_ventes' => $statistiques['total_ventes'],
                'factures_soldees' => $statistiques['factures_soldees'],
                'avance' => $statistiques['avance'],
                'encaisse' => $statistiques['encaisse'],
                'en_creance' => $statistiques['en_creance'],
                'realisation' => $realisation,
                'commission_base' => $commissions['commission_base'],
                'commission_supplementaire' => $commissions['commission_supplementaire'],
                'commission_totale' => $commissions['commission_totale'],
                'palier' => $palier['code'],
                'palier_label' => $palier['label'],
            ];
        });

        $trisAutorises = ['realisation', 'ca_total', 'commission_totale', 'total_ventes', 'factures_soldees', 'nom'];
        $tri = in_array($params['tri'] ?? null, $trisAutorises, true) ? $params['tri'] : 'realisation';
        $ordre = ($params['ordre'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $sens = $ordre === 'asc' ? 1 : -1;

        $lignesTriees = $lignes->sort(function (array $a, array $b) use ($tri, $sens): int {
            if ($tri === 'nom') {
                return strcmp((string) $a['nom'], (string) $b['nom']) * $sens;
            }

            return ((float) $a[$tri] <=> (float) $b[$tri]) * $sens;
        })->values();

        return [
            'periode' => [
                'cle' => $periode['periode'],
                'debut' => $periode['date_debut']->format('Y-m-d'),
                'fin' => $periode['date_fin']->format('Y-m-d'),
            ],
            'tri' => $tri,
            'ordre' => $ordre,
            'total' => $lignesTriees->count(),
            'data' => $lignesTriees->all(),
        ];
    }

    /**
     * Normalise une facture des deux tables vers une structure unique.
     *
     * @return array<string, mixed>
     */
    private function normaliserVente(FactureVenteDirect|Facture $facture, string $source): array
    {
        $totalTtc = (float) ($facture->total_ttc ?? 0);
        $acompte = (float) ($facture->acompte ?? 0);
        $avance = (float) ($facture->avance ?? 0);
        $paiements = (float) ($facture->relationLoaded('paiements') ? $facture->paiements->sum('montant') : 0);
        $avoirs = (float) ($facture->relationLoaded('avoirsValides') ? $facture->avoirsValides->sum('montant_ttc') : 0);
        $encaisse = $acompte + $avance + $paiements;
        $reste = $totalTtc - $encaisse - $avoirs;

        $dateFacture = $facture->date_facture;

        return [
            'id' => $facture->id,
            'source' => $source,
            'source_label' => $source === 'vente_directe' ? 'Vente directe' : 'Conversion de bordereau',
            'reference' => $facture->code_facture,
            'date_facture' => $dateFacture ? Carbon::parse($dateFacture)->format('Y-m-d') : null,
            'client' => $facture->client?->nom ?: ($facture->acheteur ?: 'Client inconnu'),
            'client_id' => $facture->client_id ?? null,
            'client_uuid' => $facture->client_uuid ?? null,
            'commercial_id' => $facture->commercial_id ?? null,
            'commercial_uuid' => $facture->commercial_uuid ?? null,
            'vendeur_id' => $facture->vendeur_id ?? null,
            'vendeur_uuid' => $facture->vendeur_uuid ?? null,
            'total_ttc' => round($totalTtc, 2),
            'acompte' => round($acompte, 2),
            'avance' => round($avance, 2),
            'paiements' => round($paiements, 2),
            'avoirs' => round($avoirs, 2),
            'encaisse' => round($encaisse, 2),
            'reste_a_payer' => round($reste, 2),
            'en_creance' => round(max($reste, 0), 2),
            'est_soldee' => $reste <= 0,
            'statut' => $facture->statut,
            'statut_label' => 'Validée',
        ];
    }
}
