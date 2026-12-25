<?php

namespace App\Http\Controllers;

use App\Models\ExerciceComptable;
use App\Models\ParametreComptable;
use App\Models\PeriodeComptable;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ParametreComptableController extends Controller
{
    public function show(): JsonResponse
    {
        $parametre = ParametreComptable::current();

        return response()->json([
            'success' => true,
            'data' => [
                'longueur_compte_general' => $parametre->longueur_compte_general,
                'longueur_compte_analytique' => $parametre->longueur_compte_analytique,
                'longueur_compte_auxiliaire' => $parametre->longueur_compte_auxiliaire,
                'monnaie_nom' => $parametre->monnaie_nom,
                'monnaie_sigle' => $parametre->monnaie_sigle,
                'monnaie_code_iso' => $parametre->monnaie_code_iso,
                'monnaie_decimales_active' => $parametre->monnaie_decimales_active,
                'monnaie_decimales' => $parametre->monnaie_decimales,
                'exercice_debut' => $parametre->exercice_debut?->format('Y-m-d') ?? '',
                'exercice_fin' => $parametre->exercice_fin?->format('Y-m-d') ?? '',
                'ran_journal_uuid' => $parametre->ran_journal_uuid,
                'ran_journal_code' => $parametre->ran_journal_code,
                'ran_journal_analytique_code' => $parametre->ran_journal_analytique_code,
                'ran_compte_ouverture' => $parametre->ran_compte_ouverture,
                'ran_compte_benefice' => $parametre->ran_compte_benefice,
                'ran_compte_perte' => $parametre->ran_compte_perte,
                'ran_compte_report_crediteur' => $parametre->ran_compte_report_crediteur,
                'ran_compte_report_debiteur' => $parametre->ran_compte_report_debiteur,
                'ran_compte_attente' => $parametre->ran_compte_attente,
                'ran_prefixe_piece' => $parametre->ran_prefixe_piece,
                'ran_libelle' => $parametre->ran_libelle,
                'ran_actif' => (bool) $parametre->ran_actif,
                'ran_reprendre_auxiliaires' => (bool) ($parametre->ran_reprendre_auxiliaires ?? true),
                'ran_reprendre_analytique' => (bool) $parametre->ran_reprendre_analytique,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'longueur_compte_general' => ['required', 'integer', 'min:3', 'max:15'],
            'longueur_compte_analytique' => ['required', 'integer', 'min:3', 'max:15'],
            'longueur_compte_auxiliaire' => ['required', 'integer', 'min:3', 'max:15'],
            'monnaie_nom' => ['required', 'string', 'max:100'],
            'monnaie_sigle' => ['required', 'string', 'max:20'],
            'monnaie_code_iso' => ['required', 'string', 'max:10'],
            'monnaie_decimales_active' => ['required', 'boolean'],
            'monnaie_decimales' => ['nullable', 'integer', 'min:0', 'max:6'],
            'exercice_debut' => ['nullable', 'date'],
            'exercice_fin' => ['nullable', 'date', 'after:exercice_debut'],
            'ran_journal_uuid' => ['nullable', 'uuid'],
            'ran_journal_code' => ['nullable', 'string', 'max:20'],
            'ran_journal_analytique_code' => ['nullable', 'string', 'max:20'],
            'ran_compte_ouverture' => ['nullable', 'string', 'max:20'],
            'ran_compte_benefice' => ['nullable', 'string', 'max:20'],
            'ran_compte_perte' => ['nullable', 'string', 'max:20'],
            'ran_compte_report_crediteur' => ['nullable', 'string', 'max:20'],
            'ran_compte_report_debiteur' => ['nullable', 'string', 'max:20'],
            'ran_compte_attente' => ['nullable', 'string', 'max:20'],
            'ran_prefixe_piece' => ['nullable', 'string', 'max:20'],
            'ran_libelle' => ['nullable', 'string', 'max:255'],
            'ran_actif' => ['nullable', 'boolean'],
            'ran_reprendre_auxiliaires' => ['nullable', 'boolean'],
            'ran_reprendre_analytique' => ['nullable', 'boolean'],
        ]);

        if (! ($validated['monnaie_decimales_active'] ?? false)) {
            $validated['monnaie_decimales'] = 0;
        } else {
            $validated['monnaie_decimales'] = (int) ($validated['monnaie_decimales'] ?? 0);
        }

        $parametre = ParametreComptable::current();
        $parametre->fill($validated);
        $parametre->save();

        $this->synchroniserExercice($parametre);

        $parametre = $parametre->fresh();
        $data = $parametre->toArray();
        $data['exercice_debut'] = $parametre->exercice_debut?->format('Y-m-d');
        $data['exercice_fin'] = $parametre->exercice_fin?->format('Y-m-d');

        return response()->json([
            'success' => true,
            'message' => 'Paramètres comptables enregistrés avec succès.',
            'data' => $data,
        ]);
    }

    private function synchroniserExercice(ParametreComptable $parametre): void
    {
        if (! $parametre->exercice_debut || ! $parametre->exercice_fin) {
            return;
        }

        $societe = null;
        if (Schema::hasTable('societes')) {
            $societe = DB::table('societes')->where('statut', true)->first() ?? DB::table('societes')->first();
        }
        $societeUuid = $societe->uuid ?? null;
        $societeId = $societe->id ?? null;
        $debut = Carbon::parse($parametre->exercice_debut)->startOfDay();
        $fin = Carbon::parse($parametre->exercice_fin)->endOfDay();
        $libelle = 'Exercice '.$debut->format('Y');

        DB::transaction(function () use ($societeUuid, $societeId, $debut, $fin, $libelle): void {
            $query = ExerciceComptable::query();
            if ($societeUuid !== null) {
                $query->where(fn ($q) => $q->where('societe_uuid', $societeUuid)->orWhereNull('societe_uuid'));
            }
            $exercice = $query->where('date_debut', $debut->toDateString())->where('date_fin', $fin->toDateString())->first();

            if (! $exercice) {
                $exercice = ExerciceComptable::query()->create([
                    'societe_uuid' => $societeUuid,
                    'societe_id' => $societeId,
                    'libelle' => $libelle,
                    'date_debut' => $debut->toDateString(),
                    'date_fin' => $fin->toDateString(),
                    'statut' => 'ouvert',
                ]);
            } else {
                $exercice->update([
                    'societe_uuid' => $exercice->societe_uuid ?: $societeUuid,
                    'societe_id' => $exercice->societe_id ?: $societeId,
                    'libelle' => $exercice->libelle ?: $libelle,
                ]);
            }

            $cursor = $debut->copy()->startOfMonth();
            $limite = $fin->copy()->startOfMonth();
            while ($cursor <= $limite) {
                $dateDebut = $cursor->greaterThan($debut) ? $cursor->copy()->startOfMonth() : $debut->copy();
                $dateFin = $cursor->copy()->endOfMonth()->lessThan($fin) ? $cursor->copy()->endOfMonth() : $fin->copy();
                PeriodeComptable::query()->firstOrCreate(
                    [
                        'exercice_uuid' => $exercice->uuid,
                        'date_debut' => $dateDebut->toDateString(),
                        'date_fin' => $dateFin->toDateString(),
                    ],
                    [
                        'exercice_id' => $exercice->id,
                        'libelle' => $dateDebut->format('Y-m'),
                        'statut' => 'ouverte',
                        'verrouillee' => false,
                    ]
                );
                $cursor->addMonth();
            }
        });
    }
}
