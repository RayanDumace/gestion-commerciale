<?php

namespace App\Http\Controllers;

use App\Models\AmortissementImmobilisation;
use App\Models\AxeAnalytique;
use App\Models\Budget;
use App\Models\CompteAuxiliaire;
use App\Models\Immobilisation;
use App\Models\LettrageComptable;
use App\Models\LigneBudget;
use App\Models\ParametreSociete;
use App\Models\SectionAnalytique;
use App\Models\VentilationAnalytique;
use App\Services\EcritureService;
use App\Services\TiersAuxiliaireService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ComptabiliteDimensionsController extends Controller
{
    public function auxiliaires(Request $request): JsonResponse
    {
        $q = CompteAuxiliaire::query()->orderBy('code');
        if ($request->filled('type_tiers')) {
            $q->where('type_tiers', $request->string('type_tiers'));
        }
        if ($request->filled('compte_collectif')) {
            $q->where('compte_collectif', $request->string('compte_collectif'));
        }

        return response()->json(['success' => true, 'data' => $q->get()]);
    }

    public function storeAuxiliaire(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type_tiers' => ['required', 'string', 'max:30'],
            'tiers_uuid' => ['nullable', 'uuid'],
            'code' => ['required', 'string', 'max:30'],
            'compte_collectif' => ['required', 'string', 'max:20'],
            'intitule' => ['required', 'string', 'max:255'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $data['uuid'] = (string) Str::uuid();
        $aux = CompteAuxiliaire::create($data);

        return response()->json(['success' => true, 'data' => $aux], 201);
    }

    public function lettrer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30'],
            'ligne_ids' => ['required', 'array', 'min:2'],
            'ligne_ids.*' => ['integer'],
            'compte_collectif' => ['nullable', 'string', 'max:20'],
        ]);
        $lignes = DB::table('lignes_ecritures')->whereIn('id', $data['ligne_ids'])->get();
        if ($lignes->count() !== count($data['ligne_ids'])) {
            return response()->json(['success' => false, 'message' => 'Certaines lignes sont introuvables.'], 422);
        }
        if ($lignes->firstWhere('lettrage_uuid', '!=', null)) {
            return response()->json(['success' => false, 'message' => 'Une ligne est déjà lettrée. Délettrez avant.'], 422);
        }
        $solde = round((float) $lignes->sum(fn ($l) => (float) $l->debit - (float) $l->credit), 2);
        if (abs($solde) > 0.01) {
            return response()->json(['success' => false, 'message' => "Lettrage impossible: solde non nul ({$solde})."], 422);
        }

        $code = $data['code'] ?: 'LET-'.now()->format('Ymd-His');
        $lettrage = LettrageComptable::create([
            'uuid' => (string) Str::uuid(),
            'code' => $code,
            'compte_collectif' => $data['compte_collectif'] ?? $lignes->first()->compte_collectif,
            'date_lettrage' => now()->toDateString(),
            'statut' => 'solde',
        ]);
        DB::table('lignes_ecritures')->whereIn('id', $data['ligne_ids'])->update([
            'lettrage_uuid' => $lettrage->uuid,
            'date_lettrage' => now()->toDateString(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $lettrage]);
    }

    public function delettrer(Request $request): JsonResponse
    {
        $data = $request->validate(['lettrage_uuid' => 'required|uuid']);
        DB::table('lignes_ecritures')->where('lettrage_uuid', $data['lettrage_uuid'])->update(['lettrage_uuid' => null, 'date_lettrage' => null, 'updated_at' => now()]);
        DB::table('lettrages_comptables')->where('uuid', $data['lettrage_uuid'])->update(['statut' => 'annule', 'updated_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function syncAuxiliaires(TiersAuxiliaireService $service): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $service->syncFromTiers()]);
    }

    public function grandLivreAuxiliaire(Request $request, TiersAuxiliaireService $service): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $service->grandLivreAuxiliaire($request->string('compte_collectif')->toString() ?: null, $request->string('auxiliaire_code')->toString() ?: null)]);
    }

    public function balanceAgee(Request $request, TiersAuxiliaireService $service): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $service->balanceAgee($request->string('type')->toString() ?: 'client')]);
    }

    public function axes(): JsonResponse
    {
        $axes = AxeAnalytique::query()->with(['sections' => fn ($q) => $q->orderBy('niveau')->orderBy('code')])->orderBy('code')->get();

        return response()->json(['success' => true, 'data' => $axes]);
    }

    public function storeAxe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'libelle' => ['required', 'string', 'max:255'],
            'type_axe' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:255'],
            'plan_code' => ['nullable', 'string', 'max:30'],
            'structure_niveaux' => ['nullable', 'string', 'max:100'],
            'longueur_code' => ['nullable', 'integer', 'min:1', 'max:30'],
            'obligatoire' => ['nullable', 'boolean'],
            'report_a_nouveau' => ['nullable', 'boolean'],
            'cloture_automatique' => ['nullable', 'boolean'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $data['uuid'] = (string) Str::uuid();
        $data['actif'] = $data['actif'] ?? true;
        $data['type_axe'] = $data['type_axe'] ?? 'centre_cout';
        $axe = AxeAnalytique::create($data);

        return response()->json(['success' => true, 'data' => $axe->load('sections')], 201);
    }

    public function updateAxe(Request $request, AxeAnalytique $axe): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'libelle' => ['required', 'string', 'max:255'],
            'type_axe' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:255'],
            'plan_code' => ['nullable', 'string', 'max:30'],
            'structure_niveaux' => ['nullable', 'string', 'max:100'],
            'longueur_code' => ['nullable', 'integer', 'min:1', 'max:30'],
            'obligatoire' => ['nullable', 'boolean'],
            'report_a_nouveau' => ['nullable', 'boolean'],
            'cloture_automatique' => ['nullable', 'boolean'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $hasDefinitives = DB::table('lignes_ecritures_analytiques as lea')
            ->join('ecritures_comptables as ec', 'ec.uuid', '=', 'lea.ecriture_uuid')
            ->where('lea.axe_uuid', $axe->uuid)->whereIn('ec.statut', ['validée', 'validee', 'definitive'])->exists();
        if ($hasDefinitives && $axe->code !== $data['code']) {
            return response()->json(['success' => false, 'message' => 'Code axe non modifiable: utilisé sur des écritures définitives.'], 422);
        }
        $axe->update($data);

        return response()->json(['success' => true, 'data' => $axe->fresh('sections')]);
    }

    public function storeSection(Request $request): JsonResponse
    {
        $data = $request->validate([
            'axe_uuid' => ['required', 'uuid'],
            'parent_uuid' => ['nullable', 'uuid'],
            'code' => ['required', 'string', 'max:30'],
            'libelle' => ['required', 'string', 'max:255'],
            'niveau' => ['nullable', 'integer', 'min:1', 'max:10'],
            'type_section' => ['nullable', 'string', 'max:30'],
            'sens' => ['nullable', 'string', 'max:10'],
            'report_a_nouveau' => ['nullable', 'boolean'],
            'solde_ouverture' => ['nullable', 'numeric'],
            'accepte_saisie' => ['nullable', 'boolean'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $axe = AxeAnalytique::where('uuid', $data['axe_uuid'])->firstOrFail();
        if ($axe->longueur_code && strlen($data['code']) !== (int) $axe->longueur_code) {
            return response()->json(['success' => false, 'message' => "Le code section doit respecter la longueur {$axe->longueur_code}."], 422);
        }
        $data['uuid'] = (string) Str::uuid();
        $data['societe_uuid'] = $axe->societe_uuid;
        $data['niveau'] = $data['niveau'] ?? 1;
        $data['type_section'] = $data['type_section'] ?? 'principale';
        $data['sens'] = $data['sens'] ?? 'debit';
        $data['accepte_saisie'] = $data['accepte_saisie'] ?? true;
        $data['actif'] = $data['actif'] ?? true;
        $section = SectionAnalytique::create($data);

        return response()->json(['success' => true, 'data' => $section], 201);
    }

    public function updateSection(Request $request, SectionAnalytique $section): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'libelle' => ['required', 'string', 'max:255'],
            'parent_uuid' => ['nullable', 'uuid'],
            'niveau' => ['nullable', 'integer', 'min:1', 'max:10'],
            'type_section' => ['nullable', 'string', 'max:30'],
            'sens' => ['nullable', 'string', 'max:10'],
            'report_a_nouveau' => ['nullable', 'boolean'],
            'solde_ouverture' => ['nullable', 'numeric'],
            'accepte_saisie' => ['nullable', 'boolean'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $used = DB::table('lignes_ecritures_analytiques')->where('section_analytique_uuid', $section->uuid)->exists()
            || DB::table('lignes_ecritures')->where('section_analytique_uuid', $section->uuid)->exists();
        if ($used && $section->code !== $data['code']) {
            return response()->json(['success' => false, 'message' => 'Code section non modifiable: déjà utilisé.'], 422);
        }
        $section->update($data);

        return response()->json(['success' => true, 'data' => $section->fresh()]);
    }

    public function ventilations(): JsonResponse
    {
        $rows = VentilationAnalytique::query()->with('lignes')->orderBy('code')->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function storeVentilation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'libelle' => ['required', 'string', 'max:255'],
            'compte_general' => ['nullable', 'string', 'max:20'],
            'axe_uuid' => ['nullable', 'uuid'],
            'type_repartition' => ['nullable', 'string', 'max:20'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.section_analytique_uuid' => ['required', 'uuid'],
            'lignes.*.pourcentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lignes.*.montant_fixe' => ['nullable', 'numeric', 'min:0'],
        ]);
        $vent = VentilationAnalytique::create([
            'uuid' => (string) Str::uuid(),
            'code' => $data['code'],
            'libelle' => $data['libelle'],
            'compte_general' => $data['compte_general'] ?? null,
            'axe_uuid' => $data['axe_uuid'] ?? null,
            'type_repartition' => $data['type_repartition'] ?? 'pourcentage',
            'actif' => true,
        ]);
        $sum = 0;
        foreach ($data['lignes'] as $l) {
            $sum += (float) ($l['pourcentage'] ?? 0);
            $vent->lignes()->create([
                'uuid' => (string) Str::uuid(),
                'section_analytique_uuid' => $l['section_analytique_uuid'],
                'pourcentage' => $l['pourcentage'] ?? null,
                'montant_fixe' => $l['montant_fixe'] ?? null,
            ]);
        }
        if (($vent->type_repartition === 'pourcentage') && abs($sum - 100) > 0.01) {
            return response()->json(['success' => false, 'message' => "La répartition doit totaliser 100% (actuel: {$sum})."], 422);
        }

        return response()->json(['success' => true, 'data' => $vent->load('lignes')], 201);
    }

    public function balanceAnalytique(Request $request): JsonResponse
    {
        $axe = $request->string('axe_uuid')->toString() ?: null;
        $dateDebut = $request->string('date_debut')->toString() ?: null;
        $dateFin = $request->string('date_fin')->toString() ?: null;
        $q = DB::table('lignes_ecritures_analytiques as lea')
            ->join('sections_analytiques as sa', 'sa.uuid', '=', 'lea.section_analytique_uuid')
            ->leftJoin('axes_analytiques as ax', 'ax.uuid', '=', 'lea.axe_uuid')
            ->leftJoin('ecritures_comptables as ec', 'ec.uuid', '=', 'lea.ecriture_uuid')
            ->selectRaw("lea.section_analytique_uuid, sa.code as section_code, sa.libelle as section_libelle, ax.code as axe_code, ax.libelle as axe_libelle,
                SUM(CASE WHEN lea.sens='debit' THEN lea.montant ELSE 0 END) as debit,
                SUM(CASE WHEN lea.sens='credit' THEN lea.montant ELSE 0 END) as credit,
                SUM(CASE WHEN lea.sens='debit' THEN lea.montant ELSE -lea.montant END) as solde")
            ->where(function ($w) {
                $w->whereNull('ec.statut')->orWhere('ec.statut', 'validée');
            })
            ->when($axe, fn ($qq) => $qq->where('lea.axe_uuid', $axe))
            ->when($dateDebut, fn ($qq) => $qq->whereDate('lea.date_ecriture', '>=', $dateDebut))
            ->when($dateFin, fn ($qq) => $qq->whereDate('lea.date_ecriture', '<=', $dateFin))
            ->groupBy('lea.section_analytique_uuid', 'sa.code', 'sa.libelle', 'ax.code', 'ax.libelle')
            ->orderBy('ax.code')->orderBy('sa.code');

        return response()->json(['success' => true, 'data' => $q->get()]);
    }

    public function grandLivreAnalytique(Request $request): JsonResponse
    {
        $section = $request->string('section_analytique_uuid')->toString() ?: null;
        $axe = $request->string('axe_uuid')->toString() ?: null;
        $rows = DB::table('lignes_ecritures_analytiques as lea')
            ->leftJoin('sections_analytiques as sa', 'sa.uuid', '=', 'lea.section_analytique_uuid')
            ->leftJoin('axes_analytiques as ax', 'ax.uuid', '=', 'lea.axe_uuid')
            ->select('lea.*', 'sa.code as section_code', 'sa.libelle as section_libelle', 'ax.code as axe_code')
            ->when($section, fn ($q) => $q->where('lea.section_analytique_uuid', $section))
            ->when($axe, fn ($q) => $q->where('lea.axe_uuid', $axe))
            ->orderBy('lea.date_ecriture')->orderBy('lea.id')->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function genererReportANouveauAnalytique(Request $request): JsonResponse
    {
        $date = $request->string('date')->toString() ?: now()->startOfYear()->toDateString();
        $axeUuid = $request->string('axe_uuid')->toString() ?: null;
        $sections = SectionAnalytique::query()
            ->when($axeUuid, fn ($q) => $q->where('axe_uuid', $axeUuid))
            ->where('report_a_nouveau', true)
            ->where('actif', true)
            ->get();
        $created = 0;
        foreach ($sections as $s) {
            $montant = (float) ($s->solde_ouverture ?? 0);
            if (abs($montant) < 0.01) {
                continue;
            }
            $exists = DB::table('lignes_ecritures_analytiques')
                ->where('section_analytique_uuid', $s->uuid)
                ->whereDate('date_ecriture', $date)
                ->where('libelle', 'Report à nouveau analytique')->exists();
            if ($exists) {
                continue;
            }
            DB::table('lignes_ecritures_analytiques')->insert([
                'uuid' => ($uid = (string) Str::uuid()),
                'ligne_ecriture_uuid' => $uid, // marqueur RAN analytique (pas de ligne comptable)
                'ecriture_uuid' => null,
                'axe_uuid' => $s->axe_uuid,
                'section_analytique_uuid' => $s->uuid,
                'montant' => abs($montant),
                'pourcentage' => 100,
                'sens' => $montant >= 0 ? ($s->sens ?: 'debit') : 'credit',
                'libelle' => 'Report à nouveau analytique',
                'date_ecriture' => $date,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created++;
        }

        return response()->json(['success' => true, 'data' => ['created' => $created, 'date' => $date]]);
    }

    public function budgets(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Budget::query()->with('lignes')->orderByDesc('id')->get()]);
    }

    public function storeBudget(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30'], 'libelle' => ['required', 'string', 'max:255'], 'exercice_uuid' => ['nullable', 'uuid']]);
        $budget = Budget::create($data + ['uuid' => (string) Str::uuid(), 'statut' => 'actif']);

        return response()->json(['success' => true, 'data' => $budget], 201);
    }

    public function storeLigneBudget(Request $request, Budget $budget): JsonResponse
    {
        $data = $request->validate([
            'compte' => ['required', 'string', 'max:20'],
            'compte_general' => ['nullable', 'string', 'max:20'],
            'intitule' => ['nullable', 'string', 'max:255'],
            'nature' => ['nullable', 'string', 'in:charge,produit'],
            'mode_prevision' => ['nullable', 'string', 'in:montant,quantite'],
            'repartition_mensuelle' => ['nullable', 'array'],
            'periode' => ['nullable', 'string', 'max:7'],
            'montant_prevu' => ['nullable', 'numeric', 'min:0'],
            'section_analytique_uuid' => ['nullable', 'uuid'],
        ]);

        $repartition = $data['repartition_mensuelle'] ?? null;
        $montantPrevu = $data['montant_prevu'] ?? null;
        if (is_array($repartition)) {
            $sum = 0;
            foreach ($repartition as $v) {
                $sum += (float) $v;
            }
            if ($montantPrevu === null || $montantPrevu == 0) {
                $montantPrevu = $sum;
            }
        }

        $ligne = $budget->lignes()->create([
            'uuid' => (string) Str::uuid(),
            'compte' => $data['compte'],
            'compte_general' => $data['compte_general'] ?? null,
            'intitule' => $data['intitule'] ?? null,
            'nature' => $data['nature'] ?? null,
            'mode_prevision' => $data['mode_prevision'] ?? null,
            'repartition_mensuelle' => $repartition,
            'periode' => $data['periode'] ?? null,
            'montant_prevu' => $montantPrevu ?? 0,
            'montant_realise' => 0,
            'section_analytique_uuid' => $data['section_analytique_uuid'] ?? null,
        ]);

        return response()->json(['success' => true, 'data' => $ligne], 201);
    }

    public function calculerRealiseBudget(Budget $budget): JsonResponse
    {
        $lignes = $budget->lignes()->get();
        foreach ($lignes as $l) {
            $q = DB::table('lignes_ecritures as le')->join('ecritures_comptables as ec', 'le.ecriture_id', '=', 'ec.id')
                ->where('ec.statut', 'validée')->where('le.compte', 'like', $l->compte.'%');
            if ($l->periode) {
                $q->whereRaw('substr(ec.date_ecriture,1,7) = ?', [$l->periode]);
            }
            if ($l->section_analytique_uuid) {
                $q->where('le.section_analytique_uuid', $l->section_analytique_uuid);
            }
            $realise = (float) $q->selectRaw('COALESCE(SUM(le.debit - le.credit),0) as v')->value('v');
            $l->update(['montant_realise' => abs($realise)]);
        }

        return response()->json(['success' => true, 'data' => $budget->fresh('lignes')]);
    }

    public function exportBudgetPdf(Budget $budget)
    {
        $budget->load('lignes');
        $entreprise = ParametreSociete::withoutGlobalScopes()->first();
        $exercice = null;
        if (Schema::hasTable('exercices_comptables')) {
            $exercice = DB::table('exercices_comptables')
                ->whereIn('statut', ['ouvert', 'en_cours', 'actif', 'OPEN', 'OUVERT'])
                ->orderByDesc('date_debut')
                ->first();
            if (! $exercice) {
                $exercice = DB::table('exercices_comptables')->orderByDesc('date_debut')->orderByDesc('id')->first();
            }
        }
        if (! $exercice && Schema::hasTable('parametre_comptables')) {
            $p = DB::table('parametre_comptables')->first();
            if ($p && (! empty($p->exercice_debut) || ! empty($p->exercice_fin))) {
                $exercice = (object) [
                    'code' => 'Exercice',
                    'date_debut' => $p->exercice_debut,
                    'date_fin' => $p->exercice_fin,
                ];
            }
        }
        if (! $exercice) {
            $exercice = (object) [
                'code' => 'Exercice '.now()->format('Y'),
                'date_debut' => now()->startOfYear()->toDateString(),
                'date_fin' => now()->endOfYear()->toDateString(),
            ];
        }
        $lignes = $budget->lignes;
        $totalPrevu = (float) $lignes->sum('montant_prevu');
        $totalRealise = (float) $lignes->sum('montant_realise');

        $logoData = null;
        $logoPath = $entreprise?->resolveLogoFilePath();
        if ($logoPath && is_file($logoPath)) {
            $mime = mime_content_type($logoPath) ?: 'image/png';
            $logoData = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('pdf.budget', [
            'budget' => $budget,
            'lignes' => $lignes,
            'entreprise' => $entreprise,
            'exercice' => $exercice,
            'totalPrevu' => $totalPrevu,
            'totalRealise' => $totalRealise,
            'ecart' => $totalRealise - $totalPrevu,
            'taux' => $totalPrevu > 0 ? ($totalRealise / $totalPrevu) * 100 : null,
            'dateExport' => now(),
            'logicielNom' => config('app.name', 'K2N Business'),
            'logicielVersion' => config('nativephp.version', env('NATIVEPHP_APP_VERSION', config('app.version', '1.0'))),
            'logoData' => $logoData,
        ])->setPaper('a4', 'landscape');

        $name = 'budget_'.preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $budget->code).'_'.now()->format('Ymd_His').'.pdf';

        return $pdf->download($name);
    }

    public function updateBudget(Request $request, Budget $budget): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30'], 'libelle' => ['required', 'string', 'max:255']]);
        $budget->update($data);

        return response()->json(['success' => true, 'data' => $budget->fresh('lignes')]);
    }

    public function destroyBudget(Budget $budget): JsonResponse
    {
        $budget->lignes()->delete();
        $budget->delete();

        return response()->json(['success' => true]);
    }

    public function updateLigneBudget(Request $request, Budget $budget, LigneBudget $ligneBudget): JsonResponse
    {
        $data = $request->validate([
            'compte' => ['required', 'string', 'max:20'],
            'compte_general' => ['nullable', 'string', 'max:20'],
            'intitule' => ['nullable', 'string', 'max:255'],
            'nature' => ['nullable', 'string', 'in:charge,produit'],
            'mode_prevision' => ['nullable', 'string', 'in:montant,quantite'],
            'repartition_mensuelle' => ['nullable', 'array'],
            'montant_prevu' => ['nullable', 'numeric', 'min:0'],
        ]);
        $repartition = $data['repartition_mensuelle'] ?? null;
        $montantPrevu = $data['montant_prevu'] ?? null;
        if (is_array($repartition)) {
            $sum = 0;
            foreach ($repartition as $v) {
                $sum += (float) $v;
            }
            if ($montantPrevu === null || $montantPrevu == 0) {
                $montantPrevu = $sum;
            }
        }
        $ligneBudget->update([
            'compte' => $data['compte'],
            'compte_general' => $data['compte_general'] ?? null,
            'intitule' => $data['intitule'] ?? null,
            'nature' => $data['nature'] ?? null,
            'mode_prevision' => $data['mode_prevision'] ?? null,
            'repartition_mensuelle' => $repartition,
            'montant_prevu' => $montantPrevu ?? $ligneBudget->montant_prevu,
        ]);

        return response()->json(['success' => true, 'data' => $ligneBudget->fresh()]);
    }

    public function destroyLigneBudget(Budget $budget, LigneBudget $ligneBudget): JsonResponse
    {
        $ligneBudget->delete();

        return response()->json(['success' => true]);
    }

    public function immobilisations(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Immobilisation::query()->with('amortissements')->orderByDesc('id')->get()]);
    }

    public function storeImmobilisation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'libelle' => ['required', 'string', 'max:255'],
            'compte_immobilisation' => ['required', 'string', 'max:20'],
            'compte_amortissement' => ['nullable', 'string', 'max:20'],
            'compte_dotation' => ['nullable', 'string', 'max:20'],
            'date_acquisition' => ['required', 'date'],
            'date_mise_en_service' => ['nullable', 'date'],
            'valeur_brute' => ['required', 'numeric', 'min:0'],
            'valeur_residuelle' => ['nullable', 'numeric', 'min:0'],
            'duree_mois' => ['required', 'integer', 'min:1', 'max:600'],
            'methode' => ['nullable', 'string', 'max:20'],
        ]);
        $data['uuid'] = (string) Str::uuid();
        $data['valeur_residuelle'] = $data['valeur_residuelle'] ?? 0;
        $data['methode'] = $data['methode'] ?? 'lineaire';
        $data['statut'] = 'actif';
        $immo = Immobilisation::create($data);
        $this->genererPlanAmortissement($immo);

        return response()->json(['success' => true, 'data' => $immo->load('amortissements')], 201);
    }

    public function comptabiliserDotations(Request $request, EcritureService $ecritureService): JsonResponse
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $immoId = $request->integer('immobilisation_id');
        $q = AmortissementImmobilisation::query()->where('statut', 'prevu')->whereDate('date_echeance', '<=', $date);
        if ($immoId) {
            $q->whereHas('immobilisation', fn ($qq) => $qq->where('id', $immoId));
        }
        $items = $q->with('immobilisation')->get();
        $created = 0;
        foreach ($items as $a) {
            $immo = $a->immobilisation ?? Immobilisation::where('uuid', $a->immobilisation_uuid)->first();
            if (! $immo || ! $immo->compte_dotation || ! $immo->compte_amortissement) {
                continue;
            }
            $res = $ecritureService->enregistrerLot([[
                'date' => $a->date_echeance,
                'libelle' => "Dotation amortissement {$immo->code} - {$immo->libelle}",
                'journal_code' => 'OD',
                'lignes' => [
                    ['compte' => $immo->compte_dotation, 'libelle' => 'Dotation aux amortissements', 'debit' => $a->montant, 'credit' => 0, 'immobilisation_uuid' => $immo->uuid],
                    ['compte' => $immo->compte_amortissement, 'libelle' => "Amortissement {$immo->libelle}", 'debit' => 0, 'credit' => $a->montant, 'immobilisation_uuid' => $immo->uuid],
                ],
            ]], null, 'amortissement_immobilisation', $a->id);
            $a->update(['statut' => 'comptabilise', 'ecriture_uuid' => $res[0]['uuid'] ?? null]);
            $created++;
        }

        return response()->json(['success' => true, 'data' => ['comptabilises' => $created]]);
    }

    public function genererPlanAmortissement(Immobilisation $immo): void
    {
        $base = max(0, (float) $immo->valeur_brute - (float) $immo->valeur_residuelle);
        $duree = max(1, (int) $immo->duree_mois);
        $mensuel = round($base / $duree, 2);
        $cumul = 0.0;
        $date = Carbon::parse($immo->date_mise_en_service ?: $immo->date_acquisition)->startOfMonth();
        for ($i = 1; $i <= $duree; $i++) {
            $montant = ($i === $duree) ? round($base - $cumul, 2) : $mensuel;
            $cumul = round($cumul + $montant, 2);
            $vnc = round((float) $immo->valeur_brute - $cumul, 2);
            $immo->amortissements()->create([
                'uuid' => (string) Str::uuid(),
                'date_echeance' => $date->copy()->endOfMonth()->toDateString(),
                'montant' => $montant,
                'cumul' => $cumul,
                'vnc' => $vnc,
                'statut' => 'prevu',
            ]);
            $date->addMonth();
        }
    }

    public function etatsFinanciers(Request $request): JsonResponse
    {
        $dateDebut = $request->input('date_debut');
        $dateFin = $request->input('date_fin');
        $rows = DB::table('lignes_ecritures as le')
            ->join('ecritures_comptables as ec', function ($join) {
                $join->on('le.ecriture_id', '=', 'ec.id');
            })
            ->where('ec.statut', 'validée')
            ->when($dateDebut, fn ($q) => $q->whereDate('ec.date_ecriture', '>=', $dateDebut))
            ->when($dateFin, fn ($q) => $q->whereDate('ec.date_ecriture', '<=', $dateFin))
            ->selectRaw('substr(le.compte,1,1) as classe, SUM(le.debit) as debit, SUM(le.credit) as credit')
            ->groupBy('classe')->orderBy('classe')->get();

        $sum = fn ($classes) => round((float) $rows->whereIn('classe', $classes)->sum(fn ($r) => ((float) $r->credit - (float) $r->debit)), 2);
        $sumDebit = fn ($classes) => round((float) $rows->whereIn('classe', $classes)->sum(fn ($r) => ((float) $r->debit - (float) $r->credit)), 2);

        $produits = $sum(['7']);
        $charges = $sumDebit(['6']);
        $resultat = round($produits - $charges, 2);

        return response()->json([
            'success' => true,
            'data' => [
                'bilan' => [
                    'actif' => [
                        'immobilisations_classe2' => $sumDebit(['2']),
                        'stocks_classe3' => $sumDebit(['3']),
                        'creances_classe4' => $sumDebit(['4']),
                        'tresorerie_classe5' => $sumDebit(['5']),
                    ],
                    'passif' => [
                        'capitaux_classe1' => $sum(['1']),
                        'dettes_classe4' => $sum(['4']),
                        'tresorerie_passif_classe5' => $sum(['5']),
                        'resultat_net' => $resultat,
                    ],
                ],
                'compte_resultat' => [
                    'produits_exploitation_classe7' => $produits,
                    'charges_exploitation_classe6' => $charges,
                    'resultat_net' => $resultat,
                ],
                'tva' => [
                    'tva_collectee_443' => round((float) DB::table('lignes_ecritures as le')->join('ecritures_comptables as ec', 'le.ecriture_id', '=', 'ec.id')->where('ec.statut', 'validée')->where('le.compte', 'like', '443%')->sum(DB::raw('le.credit - le.debit')), 2),
                    'tva_deductible_445' => round((float) DB::table('lignes_ecritures as le')->join('ecritures_comptables as ec', 'le.ecriture_id', '=', 'ec.id')->where('ec.statut', 'validée')->where('le.compte', 'like', '445%')->sum(DB::raw('le.debit - le.credit')), 2),
                ],
            ],
        ]);
    }
}
