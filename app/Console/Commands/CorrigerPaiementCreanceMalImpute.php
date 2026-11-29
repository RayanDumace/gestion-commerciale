<?php

namespace App\Console\Commands;

use App\Models\FactureVenteDirect;
use App\Models\Paiement;
use App\Models\SuiviCreance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CorrigerPaiementCreanceMalImpute extends Command
{
    protected $signature = 'creances:corriger-paiement-mal-impute
                            {--code-source=BZFA10274 : Code facture sur laquelle le paiement a été imputé à tort}
                            {--code-dest=BZFA10264 : Code facture (créance) qui aurait dû recevoir le paiement}
                            {--montant=76000 : Montant du paiement en FCFA}
                            {--suivi-only : Ne corriger que les montants suivi_creances (remonter le restant de la créance source), sans déplacer de paiement}
                            {--dry-run : Afficher les changements sans les appliquer}';

    protected $description = 'Réattribue un paiement imputé par erreur sur une créance (code-source) vers la bonne créance (code-dest) et recalcule les montants restants. Avec --suivi-only : corrige uniquement les montants des créances (cas où aucun paiement n\'est lié à la créance source).';

    public function handle(): int
    {
        $codeSource = $this->option('code-source');
        $codeDest = $this->option('code-dest');
        $montant = (float) $this->option('montant');
        $dryRun = $this->option('dry-run');
        $suiviOnly = $this->option('suivi-only');

        $this->info("Correction paiement mal imputé : {$montant} FCFA de {$codeSource} → {$codeDest}".($suiviOnly ? ' (mode suivi_creances uniquement)' : ''));
        if ($dryRun) {
            $this->warn('Mode dry-run : aucune modification en base.');
        }

        $fvdSource = FactureVenteDirect::where('code_facture', $codeSource)->first();
        $fvdDest = $suiviOnly ? null : FactureVenteDirect::where('code_facture', $codeDest)->first();

        if (! $fvdSource) {
            $this->error("Facture source introuvable : {$codeSource}");

            return 1;
        }
        if (! $suiviOnly && ! $fvdDest) {
            $this->error("Facture destination introuvable : {$codeDest}");

            return 1;
        }

        $suiviSource = SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $fvdSource->id))->first();
        $suiviDest = ! $suiviOnly && $fvdDest ? SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $fvdDest->id))->first() : null;

        if (! $suiviSource) {
            $this->error("Aucun suivi créance pour {$codeSource}.");

            return 1;
        }

        $paiementsErrones = collect();
        if (! $suiviOnly) {
            // Paiement(s) du montant donné imputé(s) à la créance source (facture_vente_direct_id ou suivi_creance_id)
            $paiementsErrones = Paiement::where('montant', $montant)
                ->where(function ($q) use ($fvdSource, $suiviSource) {
                    $q->where('facture_vente_direct_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $fvdSource->id))
                        ->orWhere('suivi_creance_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviSource->id));
                })
                ->get();
        }

        if ($suiviOnly || $paiementsErrones->isEmpty()) {
            if ($paiementsErrones->isEmpty() && ! $suiviOnly) {
                $this->warn("Aucun paiement de {$montant} FCFA trouvé pour la créance {$codeSource}.");
                $this->info("Correction en mode suivi_creances uniquement : remonter le montant restant de {$codeSource} de {$montant} FCFA.");
                if (! $this->confirm('Continuer ?', true)) {
                    return 1;
                }
            }

            return $this->appliquerCorrectionSuiviOnly($codeSource, $codeDest, $montant, $suiviSource, $suiviDest, $dryRun);
        }

        if ($paiementsErrones->count() > 1) {
            $this->warn("Plusieurs paiements de {$montant} FCFA trouvés pour {$codeSource}. Seul le premier (id={$paiementsErrones->first()->id}) sera corrigé.");
        }

        $paiement = $paiementsErrones->first();

        $this->table(
            ['Champ', 'Avant', 'Après'],
            [
                ['Paiement id', $paiement->id, $paiement->id],
                ['facture_vente_direct_id', $paiement->facture_vente_direct_id, $fvdDest->id],
                ['suivi_creance_id', $paiement->suivi_creance_id, $suiviDest ? $suiviDest->id : 'null'],
                ['Créance '.$codeSource.' montant_restant', number_format((float) $suiviSource->montant_restant, 0, ',', ' '), number_format((float) $suiviSource->montant_restant + $montant, 0, ',', ' ').' FCFA'],
            ]
        );
        if ($suiviDest) {
            $nouveauRestantDest = max(0, (float) $suiviDest->montant_restant - $montant);
            $this->line("Créance {$codeDest} montant_restant : ".number_format((float) $suiviDest->montant_restant, 0, ',', ' ').' → '.number_format($nouveauRestantDest, 0, ',', ' ').' FCFA');
        }

        if ($dryRun) {
            $this->info('Dry-run terminé. Relancez sans --dry-run pour appliquer.');

            return 0;
        }

        if (! $this->confirm('Appliquer ces corrections en base ?')) {
            $this->info('Annulé.');

            return 0;
        }

        try {
            DB::beginTransaction();

            // 1) Réattribuer le paiement à la créance destination
            $paiement->facture_id = null;
            $paiement->facture_vente_direct_id = $fvdDest->id;
            $paiement->suivi_creance_id = $suiviDest ? $suiviDest->id : null;
            $paiement->save();

            // 2) Créance source : remonter le montant restant (+76000)
            $nouveauRestantSource = (float) $suiviSource->montant_restant + $montant;
            $totalPayeSource = (float) $suiviSource->montant_initial - $nouveauRestantSource;
            $pourcentageSource = $suiviSource->montant_initial > 0
                ? round(($totalPayeSource / (float) $suiviSource->montant_initial) * 100, 2)
                : 0;
            $suiviSource->montant_restant = $nouveauRestantSource;
            $suiviSource->pourcentage_paye = $pourcentageSource;
            $suiviSource->save();
            $suiviSource->updateStatut();

            // 3) Créance destination : baisser le montant restant (-76000) si suivi existe
            if ($suiviDest) {
                $nouveauRestantDest = max(0, (float) $suiviDest->montant_restant - $montant);
                $totalPayeDest = (float) $suiviDest->montant_initial - $nouveauRestantDest;
                $pourcentageDest = $suiviDest->montant_initial > 0
                    ? round(($totalPayeDest / (float) $suiviDest->montant_initial) * 100, 2)
                    : 0;
                $suiviDest->montant_restant = $nouveauRestantDest;
                $suiviDest->pourcentage_paye = $pourcentageDest;
                $suiviDest->save();
                $suiviDest->updateStatut();
            }

            DB::commit();

            Log::info('Correction paiement mal imputé appliquée', [
                'paiement_id' => $paiement->id,
                'code_source' => $codeSource,
                'code_dest' => $codeDest,
                'montant' => $montant,
            ]);

            $this->info('Correction appliquée avec succès.');

            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur correction paiement mal imputé', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            $this->error('Erreur : '.$e->getMessage());

            return 1;
        }
    }

    /**
     * Corrige uniquement les montants en suivi_creances : remonter le restant de la créance source
     * (cas où un montant a été déduit à tort sans paiement lié, ou le paiement est déjà sur la bonne créance).
     */
    private function appliquerCorrectionSuiviOnly(string $codeSource, string $codeDest, float $montant, SuiviCreance $suiviSource, ?SuiviCreance $suiviDest, bool $dryRun): int
    {
        $nouveauRestantSource = (float) $suiviSource->montant_restant + $montant;
        $totalPayeSource = (float) $suiviSource->montant_initial - $nouveauRestantSource;
        $pourcentageSource = $suiviSource->montant_initial > 0
            ? round(($totalPayeSource / (float) $suiviSource->montant_initial) * 100, 2)
            : 0;

        $this->table(
            ['Créance', 'Montant restant avant', 'Montant restant après', 'Pourcentage payé'],
            [
                [$codeSource, number_format((float) $suiviSource->montant_restant, 0, ',', ' ').' FCFA', number_format($nouveauRestantSource, 0, ',', ' ').' FCFA', $pourcentageSource.'%'],
            ]
        );

        if ($dryRun) {
            $this->info('Dry-run : aucune modification. Relancez sans --dry-run pour appliquer.');

            return 0;
        }

        if (! $this->confirm('Appliquer la correction sur suivi_creances ?')) {
            $this->info('Annulé.');

            return 0;
        }

        try {
            DB::beginTransaction();
            $suiviSource->montant_restant = $nouveauRestantSource;
            $suiviSource->pourcentage_paye = $pourcentageSource;
            $suiviSource->save();
            $suiviSource->updateStatut();
            DB::commit();

            Log::info('Correction suivi_creances (suivi-only) appliquée', [
                'code_source' => $codeSource,
                'code_dest' => $codeDest,
                'montant' => $montant,
                'suivi_creance_id' => $suiviSource->id,
            ]);
            $this->info('Correction appliquée avec succès. Créance '.$codeSource.' : montant restant remis à '.number_format($nouveauRestantSource, 0, ',', ' ').' FCFA.');

            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur correction suivi-only', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            $this->error('Erreur : '.$e->getMessage());

            return 1;
        }
    }
}
