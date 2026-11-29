<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Services\UuidForeignKeyResolver;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChiffreMensuelComptableController extends Controller
{
    public function indicateurs(Request $request)
    {
        $periode = $this->periodeDepuisRequete($request);
        $resume = $this->resumePeriode($periode['debut'], $periode['fin'], $request);

        $debutPrecedent = $periode['debut']->copy()->subMonthNoOverflow()->startOfMonth();
        $finPrecedent = $debutPrecedent->copy()->endOfMonth();
        $precedent = $this->resumePeriode($debutPrecedent, $finPrecedent, $request);

        $evolution = $precedent['ca_ht'] > 0
            ? round((($resume['ca_ht'] - $precedent['ca_ht']) / $precedent['ca_ht']) * 100, 1)
            : ($resume['ca_ht'] > 0 ? 100 : 0);

        $difference = round($resume['ca_ttc'] - $resume['montant_paye'] - $resume['montant_avoirs'] - $resume['reste_a_payer'], 2);

        return response()->json([
            'ca_ht' => $resume['ca_ht'],
            'ca_ttc' => $resume['ca_ttc'],
            'tva_collectee' => $resume['tva_collectee'],
            'precompte' => $resume['precompte'],
            'montant_avoirs' => $resume['montant_avoirs'],
            'montant_paye' => $resume['montant_paye'],
            'reste_a_payer' => $resume['reste_a_payer'],
            'nombre_factures' => $resume['nombre_factures'],
            'nombre_avoirs' => $resume['nombre_avoirs'],
            'factures_soldees' => $resume['factures_soldees'],
            'factures_non_soldees' => $resume['factures_non_soldees'],
            'moyenne_par_facture' => $resume['nombre_factures'] > 0 ? round($resume['ca_ttc'] / $resume['nombre_factures']) : 0,
            'evolution_ca' => $evolution,
            'equilibre' => abs($difference) <= 1,
            'difference_equilibre' => $difference,
        ]);
    }

    public function repartition(Request $request)
    {
        $periode = $this->periodeDepuisRequete($request);
        $resume = $this->resumePeriode($periode['debut'], $periode['fin'], $request);

        return response()->json([
            'factures_ttc' => $resume['ca_ttc'],
            'avoirs_valides' => $resume['montant_avoirs'],
            'montant_paye' => $resume['montant_paye'],
            'reste_a_payer' => $resume['reste_a_payer'],
        ]);
    }

    public function topClients(Request $request)
    {
        $periode = $this->periodeDepuisRequete($request);
        $factures = $this->facturesPeriode($periode['debut'], $periode['fin'], $request);

        return response()->json($factures
            ->groupBy('client_uuid')
            ->map(function (Collection $lignes) {
                $premiere = $lignes->first();

                return [
                    'compte' => $premiere->client_code ?: ('CLT-'.$premiere->client_id),
                    'libelle' => $premiere->client_nom ?: 'Client non renseigne',
                    'solde' => round($lignes->sum('ttc'), 2),
                    'montant_paye' => round($lignes->sum('paye'), 2),
                    'reste_a_payer' => round($lignes->sum('reste'), 2),
                    'nombre_factures' => $lignes->count(),
                ];
            })
            ->sortByDesc('solde')
            ->take(10)
            ->values());
    }

    public function ecritures(Request $request)
    {
        $periode = $this->periodeDepuisRequete($request);
        $factures = $this->facturesPeriode($periode['debut'], $periode['fin'], $request);

        return response()->json($factures
            ->sortByDesc('date_facture')
            ->take(100)
            ->values()
            ->map(fn ($facture) => [
                'date_ecriture' => $facture->date_facture,
                'numero_ecriture' => $facture->code_facture,
                'compte' => $facture->source === 'directe' ? 'Vente directe' : 'Facture convertie',
                'libelle_ecriture' => $facture->client_nom ?: 'Client non renseigne',
                'libelle_ligne' => sprintf(
                    'HT %s | TVA %s | Avoirs %s | Paye %s | Reste %s',
                    number_format($facture->ht, 0, ',', ' '),
                    number_format($facture->tva, 0, ',', ' '),
                    number_format($facture->avoirs, 0, ',', ' '),
                    number_format($facture->paye, 0, ',', ' '),
                    number_format($facture->reste, 0, ',', ' ')
                ),
                'debit' => $facture->ttc,
                'credit' => $facture->paye + $facture->avoirs,
            ]));
    }

    public function evolution(Request $request)
    {
        $periode = $this->periodeDepuisRequete($request);
        $debut = $periode['debut']->copy()->subMonthsNoOverflow(11)->startOfMonth();
        $mois = collect();

        for ($i = 0; $i < 12; $i++) {
            $moisCourant = $debut->copy()->addMonthsNoOverflow($i);
            $resume = $this->resumePeriode($moisCourant->copy()->startOfMonth(), $moisCourant->copy()->endOfMonth(), $request);

            $mois->push([
                'mois' => $moisCourant->format('Y-m'),
                'libelle' => $moisCourant->locale('fr')->translatedFormat('M Y'),
                'ca_ht' => $resume['ca_ht'],
                'ca_ttc' => $resume['ca_ttc'],
                'tva_collectee' => $resume['tva_collectee'],
                'montant_paye' => $resume['montant_paye'],
                'reste_a_payer' => $resume['reste_a_payer'],
            ]);
        }

        return response()->json($mois);
    }

    private function periodeDepuisRequete(Request $request): array
    {
        $mois = (int) $request->get('mois', now()->month);
        $annee = (int) $request->get('annee', now()->year);
        $debut = Carbon::create($annee, $mois, 1)->startOfMonth();

        return [
            'debut' => $debut,
            'fin' => $debut->copy()->endOfMonth(),
        ];
    }

    private function resumePeriode(Carbon $debut, Carbon $fin, Request $request): array
    {
        $factures = $this->facturesPeriode($debut, $fin, $request);
        $avoirs = $this->avoirsPeriode($debut, $fin, $request);

        return [
            'ca_ht' => round($factures->sum('ht'), 2),
            'ca_ttc' => round($factures->sum('ttc'), 2),
            'tva_collectee' => round($factures->sum('tva'), 2),
            'precompte' => round($factures->sum('precompte'), 2),
            'montant_avoirs' => round($factures->sum('avoirs'), 2),
            'montant_paye' => round($factures->sum('paye'), 2),
            'reste_a_payer' => round($factures->sum('reste'), 2),
            'nombre_factures' => $factures->count(),
            'nombre_avoirs' => $avoirs->count(),
            'factures_soldees' => $factures->where('soldee', true)->count(),
            'factures_non_soldees' => $factures->where('soldee', false)->count(),
        ];
    }

    private function facturesPeriode(Carbon $debut, Carbon $fin, Request $request): Collection
    {
        $directAgenceIds = $this->agenceIdsAutorisees($request, 'facture_vente_directs');
        $convertieAgenceIds = $this->agenceIdsAutorisees($request, 'factures');
        if (empty($directAgenceIds) && empty($convertieAgenceIds)) {
            return collect();
        }

        $directes = $this->baseFactures('facture_vente_directs', 'directe', $debut, $fin, $request, $directAgenceIds)->get();
        $converties = $this->baseFactures('factures', 'convertie', $debut, $fin, $request, $convertieAgenceIds)->get();
        $factures = $directes->concat($converties)->values();

        $paiementsDirects = $this->paiementsParFacture('facture_vente_direct_uuid', 'facture_vente_directs', $directes->pluck('id'));
        $paiementsConverties = $this->paiementsParFacture('facture_uuid', 'factures', $converties->pluck('id'));
        $avoirsDirects = $this->avoirsParFacture($directes->pluck('id'), 'facture_vente_direct');
        $avoirsConverties = $this->avoirsParFacture($converties->pluck('id'), 'facture');

        return $factures->map(function ($facture) use ($paiementsDirects, $paiementsConverties, $avoirsDirects, $avoirsConverties) {
            $paiements = $facture->source === 'directe'
                ? (float) ($paiementsDirects[$facture->id] ?? 0)
                : (float) ($paiementsConverties[$facture->id] ?? 0);
            $avoirs = $facture->source === 'directe'
                ? (float) ($avoirsDirects[$facture->id] ?? 0)
                : (float) ($avoirsConverties[$facture->id] ?? 0);

            $facture->ht = (float) $facture->ht;
            $facture->tva = (float) $facture->tva;
            $facture->precompte = (float) $facture->precompte;
            $facture->ttc = (float) $facture->ttc;
            $facture->paye = min($facture->ttc, max(0, (float) $facture->acompte + $paiements));
            $facture->avoirs = max(0, $avoirs);
            $facture->reste = max(0, $facture->ttc - $facture->paye - $facture->avoirs);
            $facture->soldee = $facture->reste <= 1;

            return $facture;
        });
    }

    private function baseFactures(string $table, string $source, Carbon $debut, Carbon $fin, Request $request, array $agenceIds)
    {
        $clientColumn = UuidForeignKeyResolver::columnFor($table, 'client_uuid');
        $agenceColumn = UuidForeignKeyResolver::columnFor($table, 'agence_uuid');
        $commercialColumn = UuidForeignKeyResolver::columnFor($table, 'commercial_uuid');

        return DB::table($table.' as f')
            ->leftJoin('clients as c', 'f.'.$clientColumn, '=', 'c.'.UuidForeignKeyResolver::keyColumn('clients'))
            ->whereIn('f.'.$agenceColumn, $agenceIds)
            ->whereIn('f.statut', ['validee', 'validée'])
            ->whereDate('f.date_facture', '>=', $debut->toDateString())
            ->whereDate('f.date_facture', '<=', $fin->toDateString())
            ->when($request->filled('client_id'), fn ($q) => $q->where(
                'f.'.$clientColumn,
                UuidForeignKeyResolver::pivotValue($table, $clientColumn, 'clients', $request->client_id)
            ))
            ->when($request->filled('commercial_id'), fn ($q) => $q->where(
                'f.'.$commercialColumn,
                UuidForeignKeyResolver::pivotValue($table, $commercialColumn, 'commerciaux', $request->commercial_id)
            ))
            ->selectRaw("
                f.id,
                ? as source,
                f.code_facture,
                f.date_facture,
                f.{$clientColumn} as client_uuid,
                f.{$agenceColumn} as agence_uuid,
                f.{$commercialColumn} as commercial_uuid,
                f.{$clientColumn} as client_id,
                f.{$agenceColumn} as agence_id,
                f.{$commercialColumn} as commercial_id,
                f.mode_paiement,
                f.statut,
                COALESCE(c.code, '') as client_code,
                COALESCE(c.nom, '') as client_nom,
                COALESCE(NULLIF(f.montant_ht, 0), NULLIF(f.total_ht, 0), 0) as ht,
                COALESCE(f.montant_tva, 0) as tva,
                COALESCE(f.montant_precompte, 0) as precompte,
                COALESCE(NULLIF(f.montant_ttc, 0), NULLIF(f.total_ttc, 0), 0) as ttc,
                COALESCE(f.acompte, 0) as acompte
            ", [$source]);
    }

    private function paiementsParFacture(string $colonneUuid, string $tableFacture, Collection $ids): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $colonne = UuidForeignKeyResolver::columnFor('paiements', $colonneUuid);
        $valeurs = $this->valeursPourColonne('paiements', $colonneUuid, $tableFacture, $ids->unique()->values()->all());
        if ($valeurs === []) {
            return collect();
        }

        return DB::table('paiements')
            ->whereIn($colonne, $valeurs)
            ->select($colonne, DB::raw('SUM(COALESCE(montant, 0)) as total'))
            ->groupBy($colonne)
            ->pluck('total', $colonne)
            ->mapWithKeys(fn ($total, $cle) => [UuidForeignKeyResolver::idForUuid($tableFacture, $cle) => $total]);
    }

    private function avoirsParFacture(Collection $ids, string $type): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table('avoirs')
            ->whereIn('facture_reference', $ids->unique()->values())
            ->where('statut', 'valide')
            ->where(function ($query) use ($type) {
                $query->where('facture_type', $type)->orWhereNull('facture_type');
            })
            ->select('facture_reference', DB::raw('SUM(COALESCE(montant_ttc, 0)) as total'))
            ->groupBy('facture_reference')
            ->pluck('total', 'facture_reference');
    }

    private function avoirsPeriode(Carbon $debut, Carbon $fin, Request $request): Collection
    {
        $directAgenceIds = $this->agenceIdsAutorisees($request, 'facture_vente_directs');
        $convertieAgenceIds = $this->agenceIdsAutorisees($request, 'factures');
        if (empty($directAgenceIds) && empty($convertieAgenceIds)) {
            return collect();
        }

        $directs = DB::table('avoirs as a')
            ->join('facture_vente_directs as f', 'a.facture_reference', '=', 'f.id')
            ->where('a.statut', 'valide')
            ->where(function ($query) {
                $query->where('a.facture_type', 'facture_vente_direct')->orWhereNull('a.facture_type');
            })
            ->whereIn('f.'.UuidForeignKeyResolver::columnFor('facture_vente_directs', 'agence_uuid'), $directAgenceIds)
            ->whereDate('a.date_avoir', '>=', $debut->toDateString())
            ->whereDate('a.date_avoir', '<=', $fin->toDateString())
            ->select('a.id');

        $convertis = DB::table('avoirs as a')
            ->join('factures as f', 'a.facture_reference', '=', 'f.id')
            ->where('a.statut', 'valide')
            ->where(function ($query) {
                $query->where('a.facture_type', 'facture')->orWhereNull('a.facture_type');
            })
            ->whereIn('f.'.UuidForeignKeyResolver::columnFor('factures', 'agence_uuid'), $convertieAgenceIds)
            ->whereDate('a.date_avoir', '>=', $debut->toDateString())
            ->whereDate('a.date_avoir', '<=', $fin->toDateString())
            ->select('a.id');

        return $directs->union($convertis)->get();
    }

    private function agenceIdsAutorisees(Request $request, ?string $table = null): array
    {
        $valides = UuidForeignKeyResolver::ids('agences', Agence::getValidAgencyIds());
        $user = auth()->user();

        if ($user && ! $user->canViewAllAgencies()) {
            $agenceUtilisateur = UuidForeignKeyResolver::idForUuid('agences', $user->getAgenceId());
            $valides = array_values(array_filter(
                $valides,
                fn ($id): bool => (int) $id === (int) $agenceUtilisateur
            ));
        }

        if ($request->filled('agence_id')) {
            $agenceId = UuidForeignKeyResolver::idForUuid('agences', $request->agence_id);
            $autorisee = in_array((int) $agenceId, array_map('intval', $valides), true);
            $valides = $autorisee ? [$agenceId] : [];
        }

        if ($table === null) {
            return $valides;
        }

        return $this->valeursPourColonne($table, 'agence_uuid', 'agences', $valides);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, mixed>
     */
    private function valeursPourColonne(string $table, string $uuidColumn, string $refTable, array $ids): array
    {
        $column = UuidForeignKeyResolver::columnFor($table, $uuidColumn);

        return str_ends_with($column, '_uuid')
            ? UuidForeignKeyResolver::uuidsForIds($refTable, $ids)
            : UuidForeignKeyResolver::ids($refTable, $ids);
    }
}
