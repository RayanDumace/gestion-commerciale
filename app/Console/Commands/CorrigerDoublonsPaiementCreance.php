<?php

namespace App\Console\Commands;

use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\Paiement;
use App\Models\SuiviCreance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CorrigerDoublonsPaiementCreance extends Command
{
    protected $signature = 'creances:corriger-doublons-paiement
                            {--code= : Code facture à traiter (ex. BZFA20545). Si absent, scanne toutes les créances.}
                            {--dry-run : Afficher les changements sans les appliquer}';

    protected $description = 'Détecte et supprime les paiements en doublon sur une créance (même référence, montant, date), conserve le premier créé, recalcule avance et suivi créance.';

    public function handle(): int
    {
        $code = $this->option('code');
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Mode dry-run : aucune modification en base.');
        }

        $corrected = 0;
        $errors = 0;

        if ($code !== null && $code !== '') {
            $this->info("Traitement du code facture : {$code}");
            $result = $this->traiterCodeFacture(trim($code), $dryRun);
            if ($result === 1) {
                $errors++;
            } elseif ($result === 2) {
                $corrected++;
            }
        } else {
            $this->info('Scan de toutes les créances pour détecter les doublons...');
            $codesFactures = Facture::pluck('code_facture')->filter()->unique()->values();
            $codesFvd = FactureVenteDirect::pluck('code_facture')->filter()->unique()->values();
            $tousCodes = $codesFactures->merge($codesFvd)->unique()->values();

            foreach ($tousCodes as $c) {
                $result = $this->traiterCodeFacture($c, $dryRun);
                if ($result === 1) {
                    $errors++;
                } elseif ($result === 2) {
                    $corrected++;
                }
            }
        }

        if ($dryRun && $corrected > 0) {
            $this->info('Dry-run terminé. Relancez sans --dry-run pour appliquer les corrections.');
        }
        if ($errors > 0) {
            return 1;
        }

        return 0;
    }

    /**
     * Traite un code facture : trouve les doublons de paiements et les supprime.
     *
     * @return int 0 = rien à faire, 1 = erreur, 2 = corrections appliquées ou à appliquer
     */
    private function traiterCodeFacture(string $codeFacture, bool $dryRun): int
    {
        $facture = Facture::where('code_facture', $codeFacture)->first();
        $factureVd = FactureVenteDirect::where('code_facture', $codeFacture)->first();

        if ($facture) {
            return $this->traiterPaiementsFacture($facture, $codeFacture, $dryRun, 'factures');
        }
        if ($factureVd) {
            return $this->traiterPaiementsFactureVenteDirect($factureVd, $codeFacture, $dryRun);
        }

        if ($this->option('code')) {
            $this->error("Aucune facture trouvée pour le code : {$codeFacture}");

            return 1;
        }

        return 0;
    }

    private function traiterPaiementsFacture(Facture $facture, string $codeFacture, bool $dryRun, string $source): int
    {
        $paiements = Paiement::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))
            ->orderBy('created_at')
            ->get();

        $groupes = $paiements->groupBy(function (Paiement $p) {
            $ref = $p->reference ?? '';
            $montant = (string) round((float) $p->montant, 2);
            $date = $p->date_paiement ? Carbon::parse($p->date_paiement)->format('Y-m-d') : '';

            return $ref.'|'.$montant.'|'.$date;
        });

        $doublons = $groupes->filter(fn ($g) => $g->count() > 1);
        if ($doublons->isEmpty()) {
            return 0;
        }

        $idsASupprimer = [];
        foreach ($doublons as $groupe) {
            $garder = $groupe->first();
            $supprimer = $groupe->slice(1);
            foreach ($supprimer as $p) {
                $idsASupprimer[] = $p->id;
            }
        }

        $this->table(
            ['Code facture', 'Source', 'Paiements en doublon (ids à supprimer)'],
            [
                [$codeFacture, $source, implode(', ', $idsASupprimer)],
            ]
        );

        if ($dryRun) {
            $this->line('  [dry-run] Serait supprimé : '.implode(', ', $idsASupprimer));

            return 2;
        }

        try {
            DB::beginTransaction();

            Paiement::whereIn('id', $idsASupprimer)->delete();

            $totalPaiements = $facture->paiements()->sum('montant');
            $facture->update([
                'avance' => $totalPaiements,
                'dernier_versement' => $facture->paiements()->orderBy('date_paiement', 'desc')->first()?->montant,
                'date_dernier_versement' => $facture->paiements()->orderBy('date_paiement', 'desc')->first()?->date_paiement,
            ]);

            DB::commit();
            Log::info('Creances: doublons paiement supprimés', [
                'code_facture' => $codeFacture,
                'facture_id' => $facture->id,
                'ids_supprimes' => $idsASupprimer,
            ]);
            $this->info("  Créance {$codeFacture} : ".count($idsASupprimer).' doublon(s) supprimé(s), avance recalculée.');

            return 2;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Creances: erreur correction doublons', ['code' => $codeFacture, 'message' => $e->getMessage()]);
            $this->error("  Erreur pour {$codeFacture} : ".$e->getMessage());

            return 1;
        }
    }

    private function traiterPaiementsFactureVenteDirect(FactureVenteDirect $facture, string $codeFacture, bool $dryRun): int
    {
        $paiements = Paiement::where('facture_vente_direct_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))
            ->orderBy('created_at')
            ->get();

        $groupes = $paiements->groupBy(function (Paiement $p) {
            $ref = $p->reference ?? '';
            $montant = (string) round((float) $p->montant, 2);
            $date = $p->date_paiement ? Carbon::parse($p->date_paiement)->format('Y-m-d') : '';

            return $ref.'|'.$montant.'|'.$date;
        });

        $doublons = $groupes->filter(fn ($g) => $g->count() > 1);
        if ($doublons->isEmpty()) {
            return 0;
        }

        $idsASupprimer = [];
        foreach ($doublons as $groupe) {
            $supprimer = $groupe->slice(1);
            foreach ($supprimer as $p) {
                $idsASupprimer[] = $p->id;
            }
        }

        $this->table(
            ['Code facture', 'Source', 'Paiements en doublon (ids à supprimer)'],
            [
                [$codeFacture, 'facture_vente_directs', implode(', ', $idsASupprimer)],
            ]
        );

        if ($dryRun) {
            $this->line('  [dry-run] Serait supprimé : '.implode(', ', $idsASupprimer));

            return 2;
        }

        try {
            DB::beginTransaction();

            Paiement::whereIn('id', $idsASupprimer)->delete();

            $suiviCreance = SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))->first();
            if ($suiviCreance) {
                $acompte = (float) ($facture->acompte ?? 0);
                $totalPaye = $facture->paiements()->sum('montant');
                $totalPaye += $acompte;
                $montantInitial = (float) ($suiviCreance->montant_initial ?? 0);
                $montantRestant = max(0, $montantInitial - $totalPaye);
                $pourcentagePaye = $montantInitial > 0 ? round(($totalPaye / $montantInitial) * 100, 2) : 0;

                $suiviCreance->update([
                    'montant_restant' => $montantRestant,
                    'pourcentage_paye' => $pourcentagePaye,
                    'date_dernier_paiement' => $facture->paiements()->orderBy('date_paiement', 'desc')->first()?->date_paiement,
                ]);
                $suiviCreance->updateStatut();
            }

            DB::commit();
            Log::info('Creances: doublons paiement supprimés (FVD)', [
                'code_facture' => $codeFacture,
                'facture_vente_direct_id' => $facture->id,
                'ids_supprimes' => $idsASupprimer,
            ]);
            $this->info("  Créance {$codeFacture} : ".count($idsASupprimer).' doublon(s) supprimé(s), suivi recalculé.');

            return 2;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Creances: erreur correction doublons FVD', ['code' => $codeFacture, 'message' => $e->getMessage()]);
            $this->error("  Erreur pour {$codeFacture} : ".$e->getMessage());

            return 1;
        }
    }
}
