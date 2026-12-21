<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\Vendeur;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChiffreAffaireAnalyseService
{
    /**
     * Construit l'ensemble du rapport « Chiffre d'affaires » pour une période et des filtres donnés.
     *
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    public function analyser(array $filtres): array
    {
        $periode = $this->periodeDepuisFiltres($filtres);

        $factures = $this->facturesPeriode($filtres, $periode['debut'], $periode['fin']);
        $facturesPrecedentes = $this->facturesPeriode(
            $filtres,
            $periode['debut_precedent'],
            $periode['fin_precedent']
        );

        $resume = $this->resume($factures);
        $resumePrecedent = $this->resume($facturesPrecedentes);
        $creancesRecouvrees = $this->creancesRecouvrees($filtres, $periode['debut'], $periode['fin']);
        $kpis = $this->kpis($resume, $resumePrecedent, $creancesRecouvrees);
        $classements = $this->classements($factures, $filtres);

        return [
            'periode' => [
                'debut' => $periode['debut']->toDateString(),
                'fin' => $periode['fin']->toDateString(),
                'debut_precedent' => $periode['debut_precedent']->toDateString(),
                'fin_precedent' => $periode['fin_precedent']->toDateString(),
                'libelle' => $periode['libelle'],
            ],
            'filtres' => $this->filtresNormalises($filtres),
            'kpis' => $kpis,
            'evolution' => $this->evolution($factures, $periode),
            'classements' => $classements,
            'ecritures' => $this->ecritures($factures),
            'creances_recouvrees' => $creancesRecouvrees,
            'synthese' => $this->synthese($resume, $resumePrecedent, $classements, (bool) $kpis['equilibre'], $creancesRecouvrees),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    public function filtresNormalises(array $filtres): array
    {
        return [
            'date_debut' => $filtres['date_debut'] ?? null,
            'date_fin' => $filtres['date_fin'] ?? null,
            'mois' => $filtres['mois'] ?? null,
            'annee' => $filtres['annee'] ?? null,
            'agence_id' => $filtres['agence_id'] ?? null,
            'commercial_id' => $filtres['commercial_id'] ?? null,
            'vendeur_id' => $filtres['vendeur_id'] ?? null,
            'client_id' => $filtres['client_id'] ?? null,
            'categorie_id' => $filtres['categorie_id'] ?? null,
            'produit_id' => $filtres['produit_id'] ?? null,
            'mode_paiement' => $filtres['mode_paiement'] ?? null,
            'type_facture' => $filtres['type_facture'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array{debut: Carbon, fin: Carbon, debut_precedent: Carbon, fin_precedent: Carbon, libelle: string}
     */
    private function periodeDepuisFiltres(array $filtres): array
    {
        $debut = ! empty($filtres['date_debut'])
            ? Carbon::parse($filtres['date_debut'])->startOfDay()
            : Carbon::create((int) ($filtres['annee'] ?? now()->year), (int) ($filtres['mois'] ?? now()->month), 1)->startOfMonth();

        $fin = ! empty($filtres['date_fin'])
            ? Carbon::parse($filtres['date_fin'])->endOfDay()
            : $debut->copy()->endOfMonth();

        if ($fin->lt($debut)) {
            $fin = $debut->copy()->endOfDay();
        }

        $dureeJours = $debut->diffInDays($fin) + 1;
        $debutPrecedent = $debut->copy()->subDays($dureeJours);
        $finPrecedent = $debut->copy()->subDay();

        return [
            'debut' => $debut,
            'fin' => $fin,
            'debut_precedent' => $debutPrecedent,
            'fin_precedent' => $finPrecedent,
            'libelle' => $debut->locale('fr')->translatedFormat('d M Y').' → '.$fin->locale('fr')->translatedFormat('d M Y'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     */
    private function facturesPeriode(array $filtres, Carbon $debut, Carbon $fin): Collection
    {
        $agenceIds = $this->agencesAutorisees($filtres);
        if ($agenceIds === []) {
            return collect();
        }

        $directes = $this->baseFactures('facture_vente_directs', 'directe', $filtres, $agenceIds, $debut, $fin)->get();
        $converties = $this->baseFactures('factures', 'convertie', $filtres, $agenceIds, $debut, $fin)->get();

        $factures = $directes->concat($converties)->values();
        $paiementsDirects = $this->paiementsParFacture('facture_vente_direct', $directes->pluck('id'), 'facture_vente_directs');
        $paiementsConvertis = $this->paiementsParFacture('facture', $converties->pluck('id'), 'factures');
        $avoirsDirects = $this->avoirsParFacture($directes->pluck('id'), 'facture_vente_direct');
        $avoirsConvertis = $this->avoirsParFacture($converties->pluck('id'), 'facture');

        return $factures->map(function ($facture) use ($paiementsDirects, $paiementsConvertis, $avoirsDirects, $avoirsConvertis) {
            $estDirecte = $facture->source === 'directe';
            $referencePaiement = UuidForeignKeyResolver::keyValue(
                $estDirecte ? 'facture_vente_directs' : 'factures',
                $facture->id
            );
            $paiements = $estDirecte
                ? (float) ($paiementsDirects[$referencePaiement] ?? 0)
                : (float) ($paiementsConvertis[$referencePaiement] ?? 0);
            $avoirs = $estDirecte
                ? (float) ($avoirsDirects[$facture->id] ?? 0)
                : (float) ($avoirsConvertis[$facture->id] ?? 0);

            $facture->ht = (float) $facture->ht;
            $facture->tva = (float) $facture->tva;
            $facture->precompte = (float) $facture->precompte;
            $facture->ttc = (float) $facture->ttc;
            $facture->avoirs = max(0, $avoirs);
            $facture->paye = min($facture->ttc, max(0, (float) $facture->acompte + $paiements));
            $facture->reste = max(0, $facture->ttc - $facture->paye - $facture->avoirs);
            $facture->soldee = $facture->reste <= 1;
            $facture->cle = $facture->source.'-'.$facture->id;
            $facture->vendeur_libelle = trim(($facture->vendeur_prenom ?: '').' '.($facture->vendeur_nom ?: ''))
                ?: ($facture->vendeur ?: 'Non renseigné');
            $facture->commercial_libelle = trim(($facture->commercial_prenom ?: '').' '.($facture->commercial_nom ?: ''))
                ?: ($facture->commercial_id ? 'Commercial #'.$facture->commercial_id : 'Non renseigné');
            $facture->agence_libelle = $facture->agence_libelle ?: 'Agence #'.$facture->agence_id;
            $facture->client_libelle = $facture->client_nom ?: 'Client non renseigné';

            return $facture;
        });
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @param  array<int|string, mixed>  $agenceIds
     */
    private function baseFactures(string $table, string $source, array $filtres, array $agenceIds, Carbon $debut, Carbon $fin)
    {
        $configurationLignes = $this->configurationLignes($table);
        $clientColumn = UuidForeignKeyResolver::columnFor($table, 'client_uuid');
        $commercialColumn = UuidForeignKeyResolver::columnFor($table, 'commercial_uuid');
        $agenceColumn = UuidForeignKeyResolver::columnFor($table, 'agence_uuid');
        $vendeurColumn = UuidForeignKeyResolver::columnFor($table, 'vendeur_uuid');

        return DB::table($table.' as f')
            ->leftJoin('clients as c', 'f.'.$clientColumn, '=', 'c.'.UuidForeignKeyResolver::keyColumn('clients'))
            ->leftJoin('commerciaux as co', 'f.'.$commercialColumn, '=', 'co.'.UuidForeignKeyResolver::keyColumn('commerciaux'))
            ->leftJoin('agences as a', 'f.'.$agenceColumn, '=', 'a.'.UuidForeignKeyResolver::keyColumn('agences'))
            ->leftJoin('vendeurs as v', 'f.'.$vendeurColumn, '=', 'v.'.UuidForeignKeyResolver::keyColumn('vendeurs'))
            ->whereIn('f.'.$agenceColumn, $agenceIds)
            ->whereIn('f.statut', ['validee', 'validée'])
            ->whereDate('f.date_facture', '>=', $debut->toDateString())
            ->whereDate('f.date_facture', '<=', $fin->toDateString())
            ->when(! empty($filtres['agence_id']), fn ($q) => $q->where('f.'.$agenceColumn, UuidForeignKeyResolver::keyValue('agences', $filtres['agence_id'])))
            ->when(! empty($filtres['commercial_id']), fn ($q) => $q->where('f.'.$commercialColumn, UuidForeignKeyResolver::keyValue('commerciaux', $filtres['commercial_id'])))
            ->when(! empty($filtres['client_id']), fn ($q) => $q->where('f.'.$clientColumn, UuidForeignKeyResolver::keyValue('clients', $filtres['client_id'])))
            ->when(! empty($filtres['mode_paiement']), fn ($q) => $q->where('f.mode_paiement', $filtres['mode_paiement']))
            ->when(! empty($filtres['vendeur_id']), function ($q) use ($filtres, $vendeurColumn) {
                $vendeur = Vendeur::find($filtres['vendeur_id']);
                $nomComplet = $vendeur ? trim(($vendeur->prenom ?: '').' '.($vendeur->nom ?: '')) : null;

                $q->where(function ($query) use ($filtres, $nomComplet, $vendeurColumn) {
                    $query->where('f.'.$vendeurColumn, UuidForeignKeyResolver::keyValue('vendeurs', $filtres['vendeur_id']));
                    if ($nomComplet) {
                        $query->orWhere('f.vendeur', $nomComplet);
                    }
                });
            })
            ->when($this->sourceDemandee($filtres) !== null, function ($q) use ($source, $filtres) {
                return $this->sourceDemandee($filtres) === $source
                    ? $q
                    : $q->whereRaw('1 = 0');
            })
            ->when(! empty($filtres['categorie_id']) || ! empty($filtres['produit_id']), function ($q) use ($configurationLignes, $filtres) {
                $q->whereExists(function ($subQuery) use ($configurationLignes, $filtres) {
                    $subQuery->select(DB::raw(1))
                        ->from($configurationLignes['table'].' as l')
                        ->whereColumn('l.'.$configurationLignes['foreign_key'], 'f.'.$configurationLignes['owner_key']);

                    if (! empty($filtres['categorie_id'])) {
                        $subQuery->join('articles as art', 'l.'.$configurationLignes['article_key'], '=', 'art.'.$configurationLignes['article_owner_key'])
                            ->where('art.'.$configurationLignes['categorie_key'], UuidForeignKeyResolver::keyValue('categorie_articles', $filtres['categorie_id']));
                    }

                    if (! empty($filtres['produit_id'])) {
                        $subQuery->where('l.'.$configurationLignes['article_key'], UuidForeignKeyResolver::keyValue('articles', $filtres['produit_id']));
                    }
                });
            })
            ->selectRaw("
                f.id,
                ? as source,
                f.code_facture,
                f.date_facture,
                f.{$clientColumn} as client_id,
                f.{$clientColumn} as client_uuid,
                f.{$agenceColumn} as agence_id,
                f.{$agenceColumn} as agence_uuid,
                f.{$commercialColumn} as commercial_id,
                f.{$vendeurColumn} as vendeur_id,
                f.vendeur,
                f.mode_paiement,
                f.statut,
                COALESCE(c.nom, '') as client_nom,
                COALESCE(co.nom, '') as commercial_nom,
                COALESCE(co.prenom, '') as commercial_prenom,
                COALESCE(a.libelle, '') as agence_libelle,
                COALESCE(v.nom, '') as vendeur_nom,
                COALESCE(v.prenom, '') as vendeur_prenom,
                COALESCE(NULLIF(f.montant_ht, 0), NULLIF(f.total_ht, 0), 0) as ht,
                COALESCE(f.montant_tva, 0) as tva,
                COALESCE(f.montant_precompte, 0) as precompte,
                COALESCE(NULLIF(f.montant_ttc, 0), NULLIF(f.total_ttc, 0), 0) as ttc,
                COALESCE(f.acompte, 0) as acompte
            ", [$source]);
    }

    /**
     * @param  array<string, mixed>  $filtres
     */
    private function sourceDemandee(array $filtres): ?string
    {
        return match ($filtres['type_facture'] ?? null) {
            'vente_directe' => 'directe',
            'sur_commande' => 'convertie',
            default => null,
        };
    }

    /**
     * @return array{table: string, foreign_key: string, owner_key: string, article_key: string, article_owner_key: string, categorie_key: string, categorie_owner_key: string, tva_colonne: string}
     */
    private function configurationLignes(string $table): array
    {
        $directe = $table === 'facture_vente_directs';
        $lignesTable = $directe ? 'ligne_facture_vente_directs' : 'ligne_factures';

        return [
            'table' => $lignesTable,
            'foreign_key' => UuidForeignKeyResolver::columnFor($lignesTable, $directe ? 'facture_vente_direct_uuid' : 'facture_uuid'),
            'owner_key' => UuidForeignKeyResolver::keyColumn($table),
            'article_key' => UuidForeignKeyResolver::columnFor($lignesTable, 'article_uuid'),
            'article_owner_key' => UuidForeignKeyResolver::keyColumn('articles'),
            'categorie_key' => UuidForeignKeyResolver::columnFor('articles', 'categorie_uuid'),
            'categorie_owner_key' => UuidForeignKeyResolver::keyColumn('categorie_articles'),
            'tva_colonne' => $directe ? 'l.tva' : 'l.taux_tva',
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<int, int|string>
     */
    private function agencesAutorisees(array $filtres): array
    {
        $utilisateur = auth()->user();
        if (! $utilisateur) {
            return [];
        }

        $valides = array_map('intval', Agence::getValidAgencyIds());

        if (! $utilisateur->canViewAllAgencies()) {
            $valides = array_values(array_intersect($valides, [(int) $utilisateur->getAgenceId()]));
        }

        if (! empty($filtres['agence_id'])) {
            $agenceId = (int) $filtres['agence_id'];

            return in_array($agenceId, $valides, true)
                ? [UuidForeignKeyResolver::keyValue('agences', $agenceId)]
                : [];
        }

        return UuidForeignKeyResolver::keyValues('agences', $valides);
    }

    /**
     * Paiements encaissés pendant la période (date_paiement), filtrés via la facture liée.
     * Inclut les paiements sur créances manuelles (suivi_creances).
     *
     * @param  array<string, mixed>  $filtres
     * @return array{montant_total: float, nombre: int, lignes: array<int, array<string, mixed>>}
     */
    private function creancesRecouvrees(array $filtres, Carbon $debut, Carbon $fin): array
    {
        $agenceIds = $this->agencesAutorisees($filtres);
        if ($agenceIds === []) {
            return ['montant_total' => 0.0, 'nombre' => 0, 'lignes' => []];
        }

        $lignes = collect()
            ->concat($this->recouvrementsFactures('facture_vente_directs', 'directe', $filtres, $agenceIds, $debut, $fin))
            ->concat($this->recouvrementsFactures('factures', 'convertie', $filtres, $agenceIds, $debut, $fin))
            ->concat($this->recouvrementsCreancesManuelles($filtres, $agenceIds, $debut, $fin));

        $groupes = $lignes->groupBy(fn ($ligne) => $ligne['source'].'-'.$ligne['reference_type'].'-'.$ligne['reference_id']);

        $resultat = $groupes->map(function (Collection $groupe) {
            $premier = $groupe->first();
            $montant = round((float) $groupe->sum('montant_paiement'), 2);
            $derniereDate = $groupe->max('date_paiement');

            return [
                'reference_type' => $premier['reference_type'],
                'reference_id' => $premier['reference_id'],
                'reference' => $premier['reference'],
                'source' => $premier['source'],
                'source_libelle' => $premier['source_libelle'],
                'type' => $premier['type'],
                'client' => $premier['client'],
                'agence' => $premier['agence'],
                'commercial' => $premier['commercial'],
                'date_facture' => $premier['date_facture'],
                'date_paiement' => $derniereDate,
                'montant_facture' => round((float) $premier['montant_facture'], 2),
                'montant_recouvre' => $montant,
                'reste' => round((float) $premier['reste'], 2),
                'statut' => $premier['statut'],
                'nombre_paiements' => $groupe->count(),
            ];
        })->sortByDesc('date_paiement')->values();

        return [
            'montant_total' => round((float) $resultat->sum('montant_recouvre'), 2),
            'nombre' => $resultat->count(),
            'lignes' => $resultat->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @param  array<int|string, mixed>  $agenceIds
     * @return array<int, array<string, mixed>>
     */
    private function recouvrementsFactures(string $table, string $source, array $filtres, array $agenceIds, Carbon $debut, Carbon $fin): array
    {
        $configurationLignes = $this->configurationLignes($table);
        $clientColumn = UuidForeignKeyResolver::columnFor($table, 'client_uuid');
        $commercialColumn = UuidForeignKeyResolver::columnFor($table, 'commercial_uuid');
        $agenceColumn = UuidForeignKeyResolver::columnFor($table, 'agence_uuid');
        $vendeurColumn = UuidForeignKeyResolver::columnFor($table, 'vendeur_uuid');
        $paiementColonne = UuidForeignKeyResolver::columnFor('paiements', $source === 'directe' ? 'facture_vente_direct_uuid' : 'facture_uuid');
        $paiementCreanceColonne = UuidForeignKeyResolver::columnFor('paiements', 'suivi_creance_uuid');
        $factureKey = UuidForeignKeyResolver::keyColumn($table);

        $requete = DB::table('paiements as p')
            ->join($table.' as f', 'p.'.$paiementColonne, '=', 'f.'.$factureKey)
            ->whereNull('p.'.$paiementCreanceColonne)
            ->leftJoin('clients as c', 'f.'.$clientColumn, '=', 'c.'.UuidForeignKeyResolver::keyColumn('clients'))
            ->leftJoin('commerciaux as co', 'f.'.$commercialColumn, '=', 'co.'.UuidForeignKeyResolver::keyColumn('commerciaux'))
            ->leftJoin('agences as a', 'f.'.$agenceColumn, '=', 'a.'.UuidForeignKeyResolver::keyColumn('agences'))
            ->leftJoin('vendeurs as v', 'f.'.$vendeurColumn, '=', 'v.'.UuidForeignKeyResolver::keyColumn('vendeurs'))
            ->whereNotNull('p.'.$paiementColonne)
            ->whereIn('f.'.$agenceColumn, $agenceIds)
            ->whereIn('f.statut', ['validee', 'validée'])
            ->whereDate('p.date_paiement', '>=', $debut->toDateString())
            ->whereDate('p.date_paiement', '<=', $fin->toDateString())
            ->when(! empty($filtres['agence_id']), fn ($q) => $q->where('f.'.$agenceColumn, UuidForeignKeyResolver::keyValue('agences', $filtres['agence_id'])))
            ->when(! empty($filtres['commercial_id']), fn ($q) => $q->where('f.'.$commercialColumn, UuidForeignKeyResolver::keyValue('commerciaux', $filtres['commercial_id'])))
            ->when(! empty($filtres['client_id']), fn ($q) => $q->where('f.'.$clientColumn, UuidForeignKeyResolver::keyValue('clients', $filtres['client_id'])))
            ->when(! empty($filtres['mode_paiement']), fn ($q) => $q->where('f.mode_paiement', $filtres['mode_paiement']))
            ->when(! empty($filtres['vendeur_id']), function ($q) use ($filtres, $vendeurColumn) {
                $vendeur = Vendeur::find($filtres['vendeur_id']);
                $nomComplet = $vendeur ? trim(($vendeur->prenom ?: '').' '.($vendeur->nom ?: '')) : null;

                $q->where(function ($query) use ($filtres, $nomComplet, $vendeurColumn) {
                    $query->where('f.'.$vendeurColumn, UuidForeignKeyResolver::keyValue('vendeurs', $filtres['vendeur_id']));
                    if ($nomComplet) {
                        $query->orWhere('f.vendeur', $nomComplet);
                    }
                });
            })
            ->when($this->sourceDemandee($filtres) !== null, function ($q) use ($source, $filtres) {
                return $this->sourceDemandee($filtres) === $source ? $q : $q->whereRaw('1 = 0');
            })
            ->when(! empty($filtres['categorie_id']) || ! empty($filtres['produit_id']), function ($q) use ($configurationLignes, $filtres) {
                $q->whereExists(function ($subQuery) use ($configurationLignes, $filtres) {
                    $subQuery->select(DB::raw(1))
                        ->from($configurationLignes['table'].' as l')
                        ->whereColumn('l.'.$configurationLignes['foreign_key'], 'f.'.$configurationLignes['owner_key']);

                    if (! empty($filtres['categorie_id'])) {
                        $subQuery->join('articles as art', 'l.'.$configurationLignes['article_key'], '=', 'art.'.$configurationLignes['article_owner_key'])
                            ->where('art.'.$configurationLignes['categorie_key'], UuidForeignKeyResolver::keyValue('categorie_articles', $filtres['categorie_id']));
                    }

                    if (! empty($filtres['produit_id'])) {
                        $subQuery->where('l.'.$configurationLignes['article_key'], UuidForeignKeyResolver::keyValue('articles', $filtres['produit_id']));
                    }
                });
            });

        $lignes = $requete
            ->selectRaw("
                f.id as facture_id,
                f.code_facture,
                f.date_facture,
                f.statut,
                f.mode_paiement,
                COALESCE(NULLIF(f.montant_ttc, 0), NULLIF(f.total_ttc, 0), 0) as montant_ttc,
                COALESCE(f.acompte, 0) as acompte,
                COALESCE(c.nom, '') as client_nom,
                COALESCE(a.libelle, '') as agence_libelle,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(co.prenom, ''), ' ', COALESCE(co.nom, ''))), ''), '') as commercial_nom,
                p.date_paiement,
                COALESCE(p.montant, 0) as montant_paiement
            ")
            ->get();

        $ids = $lignes->pluck('facture_id')->filter()->unique()->values();
        $clePaiement = $source === 'directe' ? 'facture_vente_direct' : 'facture';
        $typeAvoir = $source === 'directe' ? 'facture_vente_direct' : 'facture';
        $paiements = $this->paiementsParFacture($clePaiement, $ids, $table);
        $avoirs = $this->avoirsParFacture($ids, $typeAvoir);

        return $lignes
            ->map(function ($ligne) use ($source, $table, $paiements, $avoirs) {
                $referencePaiement = UuidForeignKeyResolver::keyValue($table, $ligne->facture_id);
                $totalPaye = min((float) $ligne->montant_ttc, max(0, (float) $ligne->acompte + (float) ($paiements[$referencePaiement] ?? 0)));
                $totalAvoirs = (float) ($avoirs[$ligne->facture_id] ?? 0);
                $reste = max(0, (float) $ligne->montant_ttc - $totalPaye - $totalAvoirs);

                return [
                    'reference_type' => 'facture',
                    'reference_id' => $ligne->facture_id,
                    'reference' => $ligne->code_facture ?: ('Facture #'.$ligne->facture_id),
                    'source' => $source,
                    'source_libelle' => $source === 'directe' ? 'Vente directe' : 'Facture convertie',
                    'type' => 'Facture',
                    'client' => $ligne->client_nom ?: 'Client non renseigné',
                    'agence' => $ligne->agence_libelle ?: 'Agence non renseignée',
                    'commercial' => $ligne->commercial_nom ?: 'Non renseigné',
                    'date_facture' => $ligne->date_facture,
                    'date_paiement' => $ligne->date_paiement,
                    'montant_facture' => (float) $ligne->montant_ttc,
                    'montant_paiement' => (float) $ligne->montant_paiement,
                    'reste' => round($reste, 2),
                    'statut' => $ligne->statut,
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @param  array<int|string, mixed>  $agenceIds
     * @return array<int, array<string, mixed>>
     */
    private function recouvrementsCreancesManuelles(array $filtres, array $agenceIds, Carbon $debut, Carbon $fin): array
    {
        // Les créances manuelles sont rattachées aux factures de vente directe.
        if ($this->sourceDemandee($filtres) === 'convertie') {
            return [];
        }

        $table = 'facture_vente_directs';
        $configurationLignes = $this->configurationLignes($table);
        $clientColumn = UuidForeignKeyResolver::columnFor($table, 'client_uuid');
        $commercialColumn = UuidForeignKeyResolver::columnFor($table, 'commercial_uuid');
        $agenceColumn = UuidForeignKeyResolver::columnFor($table, 'agence_uuid');
        $vendeurColumn = UuidForeignKeyResolver::columnFor($table, 'vendeur_uuid');
        $paiementCreanceColonne = UuidForeignKeyResolver::columnFor('paiements', 'suivi_creance_uuid');
        $suiviKey = UuidForeignKeyResolver::keyColumn('suivi_creances');
        $suiviFactureColonne = UuidForeignKeyResolver::columnFor('suivi_creances', 'facture_uuid');
        $factureKey = UuidForeignKeyResolver::keyColumn($table);

        $requete = DB::table('paiements as p')
            ->join('suivi_creances as sc', 'p.'.$paiementCreanceColonne, '=', 'sc.'.$suiviKey)
            ->join($table.' as f', 'sc.'.$suiviFactureColonne, '=', 'f.'.$factureKey)
            ->leftJoin('clients as c', 'f.'.$clientColumn, '=', 'c.'.UuidForeignKeyResolver::keyColumn('clients'))
            ->leftJoin('commerciaux as co', 'f.'.$commercialColumn, '=', 'co.'.UuidForeignKeyResolver::keyColumn('commerciaux'))
            ->leftJoin('agences as a', 'f.'.$agenceColumn, '=', 'a.'.UuidForeignKeyResolver::keyColumn('agences'))
            ->leftJoin('vendeurs as v', 'f.'.$vendeurColumn, '=', 'v.'.UuidForeignKeyResolver::keyColumn('vendeurs'))
            ->whereNotNull('p.'.$paiementCreanceColonne)
            ->whereIn('f.'.$agenceColumn, $agenceIds)
            ->whereDate('p.date_paiement', '>=', $debut->toDateString())
            ->whereDate('p.date_paiement', '<=', $fin->toDateString())
            ->when(! empty($filtres['agence_id']), fn ($q) => $q->where('f.'.$agenceColumn, UuidForeignKeyResolver::keyValue('agences', $filtres['agence_id'])))
            ->when(! empty($filtres['commercial_id']), fn ($q) => $q->where('f.'.$commercialColumn, UuidForeignKeyResolver::keyValue('commerciaux', $filtres['commercial_id'])))
            ->when(! empty($filtres['client_id']), fn ($q) => $q->where('f.'.$clientColumn, UuidForeignKeyResolver::keyValue('clients', $filtres['client_id'])))
            ->when(! empty($filtres['mode_paiement']), fn ($q) => $q->where('f.mode_paiement', $filtres['mode_paiement']))
            ->when(! empty($filtres['vendeur_id']), function ($q) use ($filtres, $vendeurColumn) {
                $vendeur = Vendeur::find($filtres['vendeur_id']);
                $nomComplet = $vendeur ? trim(($vendeur->prenom ?: '').' '.($vendeur->nom ?: '')) : null;

                $q->where(function ($query) use ($filtres, $nomComplet, $vendeurColumn) {
                    $query->where('f.'.$vendeurColumn, UuidForeignKeyResolver::keyValue('vendeurs', $filtres['vendeur_id']));
                    if ($nomComplet) {
                        $query->orWhere('f.vendeur', $nomComplet);
                    }
                });
            })
            ->when(! empty($filtres['categorie_id']) || ! empty($filtres['produit_id']), function ($q) use ($configurationLignes, $filtres) {
                $q->whereExists(function ($subQuery) use ($configurationLignes, $filtres) {
                    $subQuery->select(DB::raw(1))
                        ->from($configurationLignes['table'].' as l')
                        ->whereColumn('l.'.$configurationLignes['foreign_key'], 'f.'.$configurationLignes['owner_key']);

                    if (! empty($filtres['categorie_id'])) {
                        $subQuery->join('articles as art', 'l.'.$configurationLignes['article_key'], '=', 'art.'.$configurationLignes['article_owner_key'])
                            ->where('art.'.$configurationLignes['categorie_key'], UuidForeignKeyResolver::keyValue('categorie_articles', $filtres['categorie_id']));
                    }

                    if (! empty($filtres['produit_id'])) {
                        $subQuery->where('l.'.$configurationLignes['article_key'], UuidForeignKeyResolver::keyValue('articles', $filtres['produit_id']));
                    }
                });
            });

        return $requete
            ->selectRaw("
                sc.id as suivi_id,
                sc.reference as suivi_reference,
                sc.montant_restant,
                f.id as facture_id,
                f.code_facture,
                f.date_facture,
                f.statut,
                COALESCE(NULLIF(f.montant_ttc, 0), NULLIF(f.total_ttc, 0), 0) as montant_ttc,
                COALESCE(c.nom, '') as client_nom,
                COALESCE(a.libelle, '') as agence_libelle,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(co.prenom, ''), ' ', COALESCE(co.nom, ''))), ''), '') as commercial_nom,
                p.date_paiement,
                COALESCE(p.montant, 0) as montant_paiement
            ")
            ->get()
            ->map(fn ($ligne) => [
                'reference_type' => 'creance_manuelle',
                'reference_id' => $ligne->suivi_id,
                'reference' => ($ligne->suivi_reference ?: ('CR-'.$ligne->suivi_id)).($ligne->code_facture ? ' · '.$ligne->code_facture : ''),
                'source' => 'directe',
                'source_libelle' => 'Créance manuelle',
                'type' => 'Créance manuelle',
                'client' => $ligne->client_nom ?: 'Client non renseigné',
                'agence' => $ligne->agence_libelle ?: 'Agence non renseignée',
                'commercial' => $ligne->commercial_nom ?: 'Non renseigné',
                'date_facture' => $ligne->date_facture,
                'date_paiement' => $ligne->date_paiement,
                'montant_facture' => (float) $ligne->montant_ttc,
                'montant_paiement' => (float) $ligne->montant_paiement,
                'reste' => (float) ($ligne->montant_restant ?? 0),
                'statut' => $ligne->statut,
            ])
            ->all();
    }

    private function paiementsParFacture(string $cle, Collection $ids, string $tableReference): Collection
    {
        $colonne = UuidForeignKeyResolver::columnFor('paiements', $cle.'_uuid');
        $valeurs = UuidForeignKeyResolver::keyValues($tableReference, $ids->filter()->unique()->values());
        if ($valeurs === []) {
            return collect();
        }

        return DB::table('paiements')
            ->whereIn($colonne, $valeurs)
            ->select($colonne, DB::raw('SUM(COALESCE(montant, 0)) as total'))
            ->groupBy($colonne)
            ->pluck('total', $colonne);
    }

    private function avoirsParFacture(Collection $ids, string $type): Collection
    {
        $ids = $ids->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table('avoirs')
            ->whereIn('facture_reference', $ids)
            ->where('statut', 'valide')
            ->where(function ($query) use ($type) {
                $query->where('facture_type', $type)->orWhereNull('facture_type');
            })
            ->select('facture_reference', DB::raw('SUM(COALESCE(montant_ttc, 0)) as total'))
            ->groupBy('facture_reference')
            ->pluck('total', 'facture_reference');
    }

    /** @return array<string, float|int> */
    private function resume(Collection $factures): array
    {
        $ht = round((float) $factures->sum('ht'), 2);
        $tva = round((float) $factures->sum('tva'), 2);
        $precompte = round((float) $factures->sum('precompte'), 2);
        $ttc = round((float) $factures->sum('ttc'), 2);
        $avoirs = round((float) $factures->sum('avoirs'), 2);
        $paye = round((float) $factures->sum('paye'), 2);
        $reste = round((float) $factures->sum('reste'), 2);
        $nombreFactures = $factures->count();
        $clientColumn = UuidForeignKeyResolver::hasColumn('factures', 'client_uuid')
            ? 'client_uuid'
            : 'client_id';

        return [
            'ca_ht' => $ht,
            'tva' => $tva,
            'precompte' => $precompte,
            'ca_ttc' => $ttc,
            'avoirs' => $avoirs,
            'ca_net_ttc' => round(max(0, $ttc - $avoirs), 2),
            'encaissements' => $paye,
            'creances' => $reste,
            'nombre_factures' => $nombreFactures,
            'nombre_clients' => $factures->pluck($clientColumn)->filter()->unique()->count(),
            'nombre_avoirs' => $factures->filter(fn ($facture) => $facture->avoirs > 0)->count(),
            'factures_soldees' => $factures->filter(fn ($facture) => $facture->soldee)->count(),
            'factures_non_soldees' => $factures->filter(fn ($facture) => ! $facture->soldee)->count(),
            'panier_moyen' => $nombreFactures > 0 ? round($ttc / $nombreFactures, 2) : 0,
        ];
    }

    /**
     * @param  array<string, float|int>  $resume
     * @param  array<string, float|int>  $precedent
     * @param  array<string, mixed>  $creancesRecouvrees
     * @return array<string, mixed>
     */
    private function kpis(array $resume, array $precedent, array $creancesRecouvrees = []): array
    {
        $tauxRecouvrement = $resume['ca_ttc'] > 0
            ? round((($resume['encaissements'] + $resume['avoirs']) / $resume['ca_ttc']) * 100, 1)
            : 0;
        $equilibre = round($resume['ca_ttc'] - $resume['encaissements'] - $resume['avoirs'] - $resume['creances'], 2);

        return array_merge($resume, [
            'taux_recouvrement' => $tauxRecouvrement,
            'creances_recouvrees' => (float) ($creancesRecouvrees['montant_total'] ?? 0),
            'nombre_creances_recouvrees' => (int) ($creancesRecouvrees['nombre'] ?? 0),
            'equilibre' => abs($equilibre) <= 1,
            'difference_equilibre' => $equilibre,
            'evolution' => [
                'ca_ht' => $this->pourcentageEvolution($resume['ca_ht'], $precedent['ca_ht']),
                'ca_ttc' => $this->pourcentageEvolution($resume['ca_ttc'], $precedent['ca_ttc']),
                'ca_net_ttc' => $this->pourcentageEvolution($resume['ca_net_ttc'], $precedent['ca_net_ttc']),
                'encaissements' => $this->pourcentageEvolution($resume['encaissements'], $precedent['encaissements']),
                'nombre_factures' => $this->pourcentageEvolution($resume['nombre_factures'], $precedent['nombre_factures']),
            ],
            'precedent' => $precedent,
        ]);
    }

    private function pourcentageEvolution(float|int $actuel, float|int $precedent): float
    {
        if ($precedent > 0) {
            return round((($actuel - $precedent) / $precedent) * 100, 1);
        }

        return $actuel > 0 ? 100.0 : 0.0;
    }

    /**
     * @param  array{debut: Carbon, fin: Carbon}  $periode
     * @return array<int, array<string, mixed>>
     */
    private function evolution(Collection $factures, array $periode): array
    {
        $parMois = $factures->groupBy(fn ($facture) => Carbon::parse($facture->date_facture)->format('Y-m'));
        $mois = [];
        $courant = $periode['debut']->copy()->startOfMonth();
        $fin = $periode['fin']->copy()->startOfMonth();

        while ($courant->lte($fin) && count($mois) < 36) {
            $cle = $courant->format('Y-m');
            $resume = $this->resume($parMois->get($cle, collect()));

            $mois[] = [
                'mois' => $cle,
                'libelle' => $courant->locale('fr')->translatedFormat('M Y'),
                'ca_ht' => $resume['ca_ht'],
                'ca_ttc' => $resume['ca_ttc'],
                'ca_net_ttc' => $resume['ca_net_ttc'],
                'encaissements' => $resume['encaissements'],
                'creances' => $resume['creances'],
                'nombre_factures' => $resume['nombre_factures'],
            ];

            $courant->addMonthNoOverflow();
        }

        return $mois;
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function classements(Collection $factures, array $filtres): array
    {
        $totalTtc = (float) $factures->sum('ttc');
        $dimensions = [
            'agence' => fn ($facture) => [$facture->agence_id, $facture->agence_libelle],
            'commercial' => fn ($facture) => [$facture->commercial_id, $facture->commercial_libelle],
            'vendeur' => fn ($facture) => [$facture->vendeur_id ?: $facture->vendeur, $facture->vendeur_libelle],
            'client' => fn ($facture) => [$facture->client_id, $facture->client_libelle],
            'mode_paiement' => fn ($facture) => [
                $facture->mode_paiement ?: 'non_specifie',
                $this->libelleModePaiement($facture->mode_paiement),
            ],
            'type_facture' => fn ($facture) => [
                $facture->source,
                $facture->source === 'directe' ? 'Vente directe' : 'Facture convertie',
            ],
        ];

        $resultats = [];
        foreach ($dimensions as $dimension => $extracteur) {
            $groupes = $factures->groupBy(fn ($facture) => (string) $extracteur($facture)[0]);

            $resultats[$dimension] = $groupes->map(function (Collection $lignes) use ($extracteur, $totalTtc) {
                [$cle, $libelle] = $extracteur($lignes->first());
                $ttc = round((float) $lignes->sum('ttc'), 2);

                return [
                    'cle' => $cle,
                    'libelle' => $libelle ?: 'Non renseigné',
                    'nombre_factures' => $lignes->count(),
                    'ca_ht' => round((float) $lignes->sum('ht'), 2),
                    'tva' => round((float) $lignes->sum('tva'), 2),
                    'ca_ttc' => $ttc,
                    'part_du_ca' => $totalTtc > 0 ? round(($ttc / $totalTtc) * 100, 1) : 0,
                ];
            })->sortByDesc('ca_ttc')->values()->all();
        }

        $resultats['categorie'] = $this->classementLignes($factures, 'categorie', $totalTtc);
        $resultats['produit'] = $this->classementLignes($factures, 'produit', $totalTtc);

        return $resultats;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function classementLignes(Collection $factures, string $dimension, float $totalTtc): array
    {
        $lignes = collect();

        foreach (['directe' => 'facture_vente_directs', 'convertie' => 'factures'] as $source => $table) {
            $ids = $factures->where('source', $source)->pluck('id')->filter()->unique()->values();
            if ($ids->isEmpty()) {
                continue;
            }

            $configuration = $this->configurationLignes($table);
            $valeursFactures = UuidForeignKeyResolver::keyValues($table, $ids);
            $lignes = $lignes->concat(
                DB::table($configuration['table'].' as l')
                    ->leftJoin('articles as art', 'l.'.$configuration['article_key'], '=', 'art.'.$configuration['article_owner_key'])
                    ->leftJoin('categorie_articles as cat', 'art.'.$configuration['categorie_key'], '=', 'cat.'.$configuration['categorie_owner_key'])
                    ->whereIn('l.'.$configuration['foreign_key'], $valeursFactures)
                    ->selectRaw("
                        l.{$configuration['foreign_key']} as facture_id,
                        art.{$configuration['article_owner_key']} as article_id,
                        art.code as article_code,
                        COALESCE(art.nom, l.nom) as article_nom,
                        cat.{$configuration['categorie_owner_key']} as categorie_id,
                        cat.libelle as categorie_libelle,
                        COALESCE(l.total_ligne_ht, l.quantite * l.prix_vente_ht) as ht,
                        COALESCE(l.total_ligne_ttc, COALESCE(l.total_ligne_ht, l.quantite * l.prix_vente_ht) * (1 + COALESCE({$configuration['tva_colonne']}, 0) / 100)) as ttc
                    ")
                    ->get()
                    ->map(fn ($ligne) => (object) array_merge((array) $ligne, ['source' => $source]))
            );
        }

        return $lignes->groupBy(function ($ligne) use ($dimension) {
            return (string) ($dimension === 'categorie' ? ($ligne->categorie_id ?: 0) : ($ligne->article_id ?: 0));
        })->map(function (Collection $groupe) use ($dimension, $totalTtc) {
            $premiere = $groupe->first();

            if ($dimension === 'categorie') {
                $cle = $premiere->categorie_id ?: 0;
                $libelle = $premiere->categorie_libelle ?: 'Non classé';
            } else {
                $cle = $premiere->article_id ?: 0;
                $libelle = trim(($premiere->article_code ?: '').' - '.($premiere->article_nom ?: '')) ?: 'Article non renseigné';
            }

            $ht = round((float) $groupe->sum('ht'), 2);
            $ttc = round((float) $groupe->sum('ttc'), 2);

            return [
                'cle' => $cle,
                'libelle' => $libelle,
                'nombre_factures' => $groupe->map(fn ($ligne) => $ligne->source.'-'.$ligne->facture_id)->unique()->count(),
                'ca_ht' => $ht,
                'tva' => round($ttc - $ht, 2),
                'ca_ttc' => $ttc,
                'part_du_ca' => $totalTtc > 0 ? round(($ttc / $totalTtc) * 100, 1) : 0,
            ];
        })->sortByDesc('ca_ttc')->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ecritures(Collection $factures): array
    {
        return $factures
            ->sortByDesc('date_facture')
            ->map(fn ($facture) => [
                'id' => $facture->cle,
                'date' => $facture->date_facture,
                'numero' => $facture->code_facture,
                'source' => $facture->source === 'directe' ? 'Vente directe' : 'Facture convertie',
                'client' => $facture->client_libelle,
                'agence' => $facture->agence_libelle,
                'commercial' => $facture->commercial_libelle,
                'ht' => $facture->ht,
                'tva' => $facture->tva,
                'precompte' => $facture->precompte,
                'ttc' => $facture->ttc,
                'avoirs' => $facture->avoirs,
                'paye' => $facture->paye,
                'reste' => $facture->reste,
                'debit' => $facture->ttc,
                'credit' => round($facture->paye + $facture->avoirs, 2),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, float|int>  $resume
     * @param  array<string, float|int>  $precedent
     * @param  array<string, array<int, array<string, mixed>>>  $classements
     * @param  array<string, mixed>  $creancesRecouvrees
     * @return array<int, string>
     */
    private function synthese(array $resume, array $precedent, array $classements, bool $equilibre, array $creancesRecouvrees = []): array
    {
        $evolution = $this->pourcentageEvolution($resume['ca_ttc'], $precedent['ca_ttc']);
        $synthese = [
            sprintf(
                'Le chiffre d\'affaires TTC facturé s\'élève à %s FCFA, en %s de %s %% par rapport à la période précédente (%s FCFA).',
                $this->formatNombre($resume['ca_ttc']),
                $evolution >= 0 ? 'hausse' : 'baisse',
                $this->formatNombre(abs($evolution)),
                $this->formatNombre($precedent['ca_ttc'])
            ),
            sprintf(
                'Les encaissements et avoirs couvrent %s %% du facturé ; il reste %s FCFA de créances sur %s factures.',
                $this->formatTaux($resume['ca_ttc'] > 0 ? round((($resume['encaissements'] + $resume['avoirs']) / $resume['ca_ttc']) * 100, 1) : 0),
                $this->formatNombre($resume['creances']),
                $this->formatNombre($resume['nombre_factures'])
            ),
        ];

        if (($creancesRecouvrees['montant_total'] ?? 0) > 0) {
            $synthese[] = sprintf(
                'Créances recouvrées sur la période : %s FCFA (%s facture(s)/créance(s) concernée(s)).',
                $this->formatNombre($creancesRecouvrees['montant_total']),
                $this->formatNombre($creancesRecouvrees['nombre'] ?? 0)
            );
        }

        if ($resume['avoirs'] > 0) {
            $synthese[] = sprintf(
                'Les avoirs validés représentent %s %% du chiffre d\'affaires TTC, soit %s FCFA.',
                $this->formatTaux($resume['ca_ttc'] > 0 ? round(($resume['avoirs'] / $resume['ca_ttc']) * 100, 1) : 0),
                $this->formatNombre($resume['avoirs'])
            );
        }

        foreach (['client' => 'client', 'agence' => 'agence', 'produit' => 'produit'] as $dimension => $libelle) {
            $premier = $classements[$dimension][0] ?? null;
            if ($premier) {
                $synthese[] = sprintf(
                    'Premier %s : %s avec %s FCFA (%s %% du CA).',
                    $libelle,
                    $premier['libelle'],
                    $this->formatNombre($premier['ca_ttc']),
                    $this->formatNombre($premier['part_du_ca'])
                );
            }
        }

        $synthese[] = $equilibre
            ? 'L\'équilibre comptable Facturé = Encaissé + Avoirs + Créances est vérifié.'
            : 'Un écart d\'équilibre comptable est détecté : vérifiez les règlements et avoirs.';

        return $synthese;
    }

    private function formatNombre(float|int $nombre): string
    {
        return number_format((float) $nombre, 0, ',', ' ');
    }

    private function formatTaux(float|int $taux): string
    {
        return number_format((float) $taux, 1, ',', ' ');
    }

    private function libelleModePaiement(?string $mode): string
    {
        $libelles = [
            'espece' => 'Espèces',
            'especes' => 'Espèces',
            'cheque' => 'Chèque',
            'virement' => 'Virement',
            'carte' => 'Carte bancaire',
            'mobile' => 'Mobile Money',
            'credit' => 'Crédit',
        ];

        return $libelles[$mode] ?? ($mode ?: 'Non spécifié');
    }
}
