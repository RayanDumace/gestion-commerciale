<?php

namespace App\Http\Controllers;

use App\Models\DepartementService;
use App\Models\ExerciceComptable;
use App\Models\ModeleEcriture;
use App\Models\PeriodeComptable;
use App\Models\TauxChange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ComptabiliteParametrageController extends Controller
{
    public function modeles(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ModeleEcriture::with('lignes')->orderBy('code')->get()]);
    }

    public function storeModele(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => 'required|string|max:30', 'libelle' => 'required|string|max:255', 'journal_code' => 'nullable|string|max:20', 'lignes' => 'required|array|min:1', 'lignes.*.compte' => 'required|string|max:20', 'lignes.*.libelle' => 'nullable|string|max:255', 'lignes.*.sens' => 'required|in:debit,credit', 'lignes.*.montant' => 'nullable|numeric', 'lignes.*.pourcentage' => 'nullable|numeric', 'lignes.*.ordre' => 'nullable|integer']);
        $modele = ModeleEcriture::create(['uuid' => (string) Str::uuid(), 'code' => $data['code'], 'libelle' => $data['libelle'], 'journal_code' => $data['journal_code'] ?? null, 'actif' => true]);
        foreach ($data['lignes'] as $i => $l) {
            $modele->lignes()->create(['uuid' => (string) Str::uuid(), 'compte' => $l['compte'], 'libelle' => $l['libelle'] ?? null, 'sens' => $l['sens'], 'montant' => $l['montant'] ?? null, 'pourcentage' => $l['pourcentage'] ?? null, 'ordre' => $l['ordre'] ?? ($i + 1)]);
        }

        return response()->json(['success' => true, 'data' => $modele->load('lignes')], 201);
    }

    public function regles(): JsonResponse
    {
        $rows = DB::table('parametres_comptabilisation')->orderBy('cle')->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function upsertRegle(Request $request): JsonResponse
    {
        $data = $request->validate(['cle' => 'required|string|max:100', 'valeur' => 'nullable|string|max:255', 'type' => 'nullable|string|max:30', 'description' => 'nullable|string|max:255', 'actif' => 'nullable|boolean']);
        $existing = DB::table('parametres_comptabilisation')->where('cle', $data['cle'])->whereNull('societe_uuid')->first();
        if ($existing) {
            $used = DB::table('ecritures_comptables')->where('statut', 'validée')->exists();
            // règle modifiable mais versionnée
            DB::table('parametres_comptabilisation')->where('id', $existing->id)->update([
                'valeur' => $data['valeur'] ?? $existing->valeur,
                'type' => $data['type'] ?? $existing->type,
                'description' => $data['description'] ?? $existing->description,
                'actif' => $data['actif'] ?? $existing->actif,
                'version' => ((int) $existing->version) + 1,
                'updated_at' => now(),
            ]);
            $row = DB::table('parametres_comptabilisation')->where('id', $existing->id)->first();
        } else {
            $id = DB::table('parametres_comptabilisation')->insertGetId([
                'uuid' => (string) Str::uuid(), 'societe_uuid' => null, 'cle' => $data['cle'], 'valeur' => $data['valeur'] ?? '', 'type' => $data['type'] ?? 'string', 'actif' => $data['actif'] ?? true, 'version' => 1, 'description' => $data['description'] ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $row = DB::table('parametres_comptabilisation')->where('id', $id)->first();
        }

        return response()->json(['success' => true, 'data' => $row]);
    }

    public function tauxChanges(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => TauxChange::orderByDesc('date_effet')->get()]);
    }

    public function storeTauxChange(Request $request): JsonResponse
    {
        $data = $request->validate(['devise_source' => 'nullable|string|max:10', 'devise_cible' => 'required|string|max:10', 'taux' => 'required|numeric|min:0.000001', 'date_effet' => 'required|date', 'actif' => 'nullable|boolean']);
        $row = TauxChange::create(['uuid' => (string) Str::uuid(), 'devise_source' => $data['devise_source'] ?? 'XAF', 'devise_cible' => strtoupper($data['devise_cible']), 'taux' => $data['taux'], 'date_effet' => $data['date_effet'], 'actif' => $data['actif'] ?? true]);

        return response()->json(['success' => true, 'data' => $row], 201);
    }

    public function departements(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => DepartementService::orderBy('code')->get()]);
    }

    public function storeDepartement(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => 'required|string|max:30', 'libelle' => 'required|string|max:255', 'type' => 'nullable|in:departement,service', 'actif' => 'nullable|boolean']);
        $row = DepartementService::create(['uuid' => (string) Str::uuid(), 'code' => $data['code'], 'libelle' => $data['libelle'], 'type' => $data['type'] ?? 'departement', 'actif' => $data['actif'] ?? true]);

        return response()->json(['success' => true, 'data' => $row], 201);
    }

    public function exercices(): JsonResponse
    {
        $exercices = ExerciceComptable::query()->with('periodes')->orderByDesc('date_debut')->get();

        return response()->json(['success' => true, 'data' => $exercices]);
    }

    public function cloturerPeriode(PeriodeComptable $periode): JsonResponse
    {
        $periode->update(['statut' => 'cloturee', 'verrouillee' => true, 'verrouille_at' => now(), 'cloture_at' => now()]);

        return response()->json(['success' => true, 'data' => $periode->fresh()]);
    }

    public function ouvrirPeriode(PeriodeComptable $periode): JsonResponse
    {
        $hasDefinitives = DB::table('ecritures_comptables')->where('periode_uuid', $periode->uuid)->whereIn('statut', ['validée', 'validee', 'definitive'])->exists();
        if ($hasDefinitives) {
            return response()->json(['success' => false, 'message' => 'Réouverture interdite: la période contient des écritures définitives.'], 422);
        }
        $periode->update(['statut' => 'ouverte', 'verrouillee' => false, 'verrouille_at' => null]);

        return response()->json(['success' => true, 'data' => $periode->fresh()]);
    }

    public function cloturerExercice(ExerciceComptable $exercice): JsonResponse
    {
        $exercice->update(['statut' => 'cloture', 'cloture_at' => now()]);
        $exercice->periodes()->update(['statut' => 'cloturee', 'verrouillee' => true, 'verrouille_at' => now(), 'cloture_at' => now(), 'updated_at' => now()]);

        return response()->json(['success' => true, 'data' => $exercice->fresh('periodes')]);
    }
}
