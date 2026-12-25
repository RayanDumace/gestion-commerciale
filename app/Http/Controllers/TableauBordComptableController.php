<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TableauBordComptableController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $exerciceUuid = $request->string('exercice_uuid')->toString() ?: null;
        $dateDebut = $request->string('date_debut')->toString() ?: null;
        $dateFin = $request->string('date_fin')->toString() ?: null;
        $journalUuid = $request->string('journal_uuid')->toString() ?: null;
        $agenceUuid = $request->string('agence_uuid')->toString() ?: null;
        $sectionAnalytique = $request->string('section_analytique_uuid')->toString() ?: null;

        $moisDebut = $dateDebut ? Carbon::parse($dateDebut)->startOfDay() : now()->startOfMonth();
        $moisFin = $dateFin ? Carbon::parse($dateFin)->endOfDay() : now()->endOfMonth();

        $ecritures = DB::table('ecritures_comptables as ec')
            ->leftJoin('lignes_ecritures as le', 'le.ecriture_id', '=', 'ec.id')
            ->when($exerciceUuid && Schema::hasColumn('ecritures_comptables', 'exercice_uuid'), fn ($q) => $q->where('ec.exercice_uuid', $exerciceUuid))
            ->when($journalUuid && Schema::hasColumn('ecritures_comptables', 'journal_uuid'), fn ($q) => $q->where('ec.journal_uuid', $journalUuid))
            ->when($agenceUuid && Schema::hasColumn('ecritures_comptables', 'agence_uuid'), fn ($q) => $q->where('ec.agence_uuid', $agenceUuid))
            ->when($sectionAnalytique && Schema::hasColumn('lignes_ecritures', 'section_analytique_uuid'), fn ($q) => $q->where('le.section_analytique_uuid', $sectionAnalytique));

        $mois = (clone $ecritures)->whereBetween('ec.date_ecriture', [$moisDebut->toDateString(), $moisFin->toDateString()])->where('ec.statut', 'validée');
        $ca = (float) (clone $mois)->where('le.compte', 'like', '7%')->selectRaw('COALESCE(SUM(le.credit - le.debit),0) as v')->value('v');
        $charges = (float) (clone $mois)->where('le.compte', 'like', '6%')->selectRaw('COALESCE(SUM(le.debit - le.credit),0) as v')->value('v');

        $soldeComptes = function (string $prefix) use ($exerciceUuid, $journalUuid, $agenceUuid, $sectionAnalytique): float {
            $q = DB::table('lignes_ecritures as le')->join('ecritures_comptables as ec', 'le.ecriture_id', '=', 'ec.id')
                ->where('ec.statut', 'validée')->where('le.compte', 'like', $prefix.'%')
                ->when($exerciceUuid && Schema::hasColumn('ecritures_comptables', 'exercice_uuid'), fn ($qq) => $qq->where('ec.exercice_uuid', $exerciceUuid))
                ->when($journalUuid && Schema::hasColumn('ecritures_comptables', 'journal_uuid'), fn ($qq) => $qq->where('ec.journal_uuid', $journalUuid))
                ->when($agenceUuid && Schema::hasColumn('ecritures_comptables', 'agence_uuid'), fn ($qq) => $qq->where('ec.agence_uuid', $agenceUuid))
                ->when($sectionAnalytique && Schema::hasColumn('lignes_ecritures', 'section_analytique_uuid'), fn ($qq) => $qq->where('le.section_analytique_uuid', $sectionAnalytique));

            return (float) $q->selectRaw('COALESCE(SUM(le.debit - le.credit),0) as v')->value('v');
        };

        $banques = [];
        if (Schema::hasTable('comptes_bancaires')) {
            $cols = array_values(array_filter(['id', 'numero_compte', 'banque', 'intitule', 'solde_actuel', 'solde'], fn ($c) => Schema::hasColumn('comptes_bancaires', $c)));
            $banques = DB::table('comptes_bancaires')->select($cols ?: ['id'])->get();
        }
        $caisses = [];
        if (Schema::hasTable('caisses')) {
            $cols = array_values(array_filter(['id', 'nom', 'libelle', 'solde_actuel', 'solde'], fn ($c) => Schema::hasColumn('caisses', $c)));
            $caisses = DB::table('caisses')->select($cols ?: ['id'])->get();
        }

        $facturesAComptabiliser = 0;
        if (Schema::hasTable('factures') && Schema::hasColumn('factures', 'statut_comptable')) {
            $facturesAComptabiliser = DB::table('factures')->where(function ($q) {
                $q->whereNull('statut_comptable')->orWhere('statut_comptable', '!=', 'comptabilisee');
            })->count();
        } elseif (Schema::hasTable('facture_vente_directs') && Schema::hasColumn('facture_vente_directs', 'statut_comptable')) {
            $facturesAComptabiliser = DB::table('facture_vente_directs')->where(function ($q) {
                $q->whereNull('statut_comptable')->orWhere('statut_comptable', '!=', 'comptabilisee');
            })->count();
        }
        $facturesEchues = 0;
        if (Schema::hasTable('factures') && Schema::hasColumn('factures', 'date_echeance')) {
            $facturesEchues = DB::table('factures')->whereDate('date_echeance', '<', now()->toDateString())->whereNotIn('statut', ['payee', 'annulee', 'payé', 'annulé'])->count();
        }

        $creancesClients = (Schema::hasTable('clients') && Schema::hasColumn('clients', 'solde'))
            ? (float) DB::table('clients')->sum('solde')
            : max(0, $soldeComptes('411'));
        $dettesFournisseurs = 0.0;
        if (Schema::hasTable('ordres_achat') && Schema::hasColumn('ordres_achat', 'montant_ttc') && Schema::hasColumn('ordres_achat', 'montant_paye')) {
            $dettesFournisseurs = (float) DB::table('ordres_achat')->whereIn('statut', ['valide', 'partiellement_recu', 'recu'])->selectRaw('COALESCE(SUM(montant_ttc - montant_paye),0) as v')->value('v');
        } elseif (Schema::hasTable('fournisseurs') && Schema::hasColumn('fournisseurs', 'solde')) {
            $dettesFournisseurs = (float) DB::table('fournisseurs')->sum('solde');
        } else {
            $dettesFournisseurs = max(0, -$soldeComptes('401'));
        }

        $ecrituresBrouillon = DB::table('ecritures_comptables')->where('statut', 'brouillon')->count();
        $ecrituresAttente = DB::table('ecritures_comptables')->whereIn('statut', ['en_attente', 'a_valider', 'soumise'])->count();
        $ecrituresValidees = DB::table('ecritures_comptables')->where('statut', 'validée')->count();

        $rapproNonTermines = 0;
        if (Schema::hasTable('rapprochements_bancaires') && Schema::hasColumn('rapprochements_bancaires', 'statut')) {
            $rapproNonTermines = DB::table('rapprochements_bancaires')->where('statut', '!=', 'termine')->count();
        }
        $cloture = [];
        if (Schema::hasTable('periodes_comptables')) {
            $total = DB::table('periodes_comptables')->count();
            $closes = DB::table('periodes_comptables')->where(function ($q) {
                $q->where('verrouillee', true)->orWhere('statut', 'cloturee');
            })->count();
            $cloture = ['total' => $total, 'cloturees' => $closes, 'pourcentage' => $total > 0 ? round($closes * 100 / $total, 1) : 0];
        }

        $anomalies = [];
        $desequilibrees = DB::table('ecritures_comptables as ec')
            ->leftJoin('lignes_ecritures as le', 'le.ecriture_id', '=', 'ec.id')
            ->selectRaw('ec.id, ec.numero, COALESCE(SUM(le.debit),0) as d, COALESCE(SUM(le.credit),0) as c')
            ->groupBy('ec.id', 'ec.numero')
            ->havingRaw('ABS(COALESCE(SUM(le.debit),0) - COALESCE(SUM(le.credit),0)) > 0.01')
            ->limit(10)->get();
        foreach ($desequilibrees as $d) {
            $anomalies[] = ['type' => 'ecriture_desequilibree', 'message' => "Écriture {$d->numero} déséquilibrée", 'niveau' => 'critique'];
        }
        $sansLignes = DB::table('ecritures_comptables as ec')->leftJoin('lignes_ecritures as le', 'le.ecriture_id', '=', 'ec.id')
            ->whereNull('le.id')->limit(10)->pluck('ec.numero');
        foreach ($sansLignes as $n) {
            $anomalies[] = ['type' => 'ecriture_sans_ligne', 'message' => "Écriture {$n} sans lignes", 'niveau' => 'warning'];
        }

        $echeances = [];
        if (Schema::hasTable('echeances_fiscales')) {
            $echeances = DB::table('echeances_fiscales')->whereDate('date_echeance', '>=', now()->toDateString())->orderBy('date_echeance')->limit(10)->get();
        }

        $immobilisations = Schema::hasTable('immobilisations') ? [
            'nombre' => DB::table('immobilisations')->count(),
            'valeur_brute' => (float) DB::table('immobilisations')->sum('valeur_brute'),
            'vnc' => (float) DB::table('amortissements_immobilisations')->whereIn('id', function ($q) {
                $q->selectRaw('MAX(id)')->from('amortissements_immobilisations')->groupBy('immobilisation_uuid');
            })->sum('vnc'),
        ] : ['nombre' => 0, 'valeur_brute' => 0, 'vnc' => 0];

        $stocks = ['valeur' => 0, 'articles' => 0];
        if (Schema::hasTable('articles')) {
            $stocks['articles'] = DB::table('articles')->count();
            $stockCol = Schema::hasColumn('articles', 'stock') ? 'stock' : (Schema::hasColumn('articles', 'quantite_stock') ? 'quantite_stock' : null);
            $prixCol = Schema::hasColumn('articles', 'prix_achat') ? 'prix_achat' : (Schema::hasColumn('articles', 'prix_vente') ? 'prix_vente' : null);
            if ($stockCol && $prixCol) {
                $stocks['valeur'] = (float) DB::table('articles')->selectRaw("COALESCE(SUM(COALESCE($stockCol,0) * COALESCE($prixCol,0)),0) as v")->value('v');
            }
        }

        return response()->json([
            'success' => true,
            'filters' => [
                'exercices' => Schema::hasTable('exercices_comptables') ? DB::table('exercices_comptables')->orderByDesc('date_debut')->get(['uuid', 'libelle', 'date_debut', 'date_fin', 'statut']) : [],
                'journaux' => Schema::hasTable('journal_comptables') ? DB::table('journal_comptables')->orderBy('code')->get(['uuid', 'code', 'libelle']) : [],
                'agences' => Schema::hasTable('agences') ? DB::table('agences')->orderBy('nom')->get(['uuid', 'nom']) : [],
                'sections_analytiques' => Schema::hasTable('sections_analytiques') ? DB::table('sections_analytiques')->orderBy('code')->get(['uuid', 'code', 'libelle']) : [],
            ],
            'kpis' => [
                'chiffre_affaires_mois' => round($ca, 2),
                'charges_mois' => round($charges, 2),
                'resultat_provisoire' => round($ca - $charges, 2),
                'solde_banques' => round((float) collect($banques)->sum('solde_actuel'), 2),
                'solde_caisse' => round((float) collect($caisses)->sum('solde_actuel'), 2),
                'creances_clients' => round($creancesClients, 2),
                'dettes_fournisseurs' => round($dettesFournisseurs, 2),
                'factures_a_comptabiliser' => $facturesAComptabiliser,
                'factures_echues_impayees' => $facturesEchues,
                'ecritures_brouillon' => $ecrituresBrouillon,
                'ecritures_en_attente' => $ecrituresAttente,
                'ecritures_validees' => $ecrituresValidees,
                'rapprochements_non_termines' => $rapproNonTermines,
            ],
            'details' => [
                'banques' => $banques,
                'caisses' => $caisses,
                'echeances_fiscales_sociales' => $echeances,
                'immobilisations' => $immobilisations,
                'stocks' => $stocks,
                'cloture' => $cloture,
                'anomalies' => $anomalies,
                'periode' => ['debut' => $moisDebut->toDateString(), 'fin' => $moisFin->toDateString()],
            ],
        ]);
    }
}
