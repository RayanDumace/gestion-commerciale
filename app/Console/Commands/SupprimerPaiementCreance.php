<?php

namespace App\Console\Commands;

use App\Models\FactureVenteDirect;
use App\Models\Paiement;
use App\Models\SuiviCreance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SupprimerPaiementCreance extends Command
{
    protected $signature = 'creances:supprimer-paiement
                            {paiement_id? : ID du paiement à supprimer (ex: 108)}
                            {--code-facture= : Code facture (ex: BZFA10256) : affiche les paiements de la créance ou supprime si un seul}
                            {--dry-run : Afficher les changements sans modifier la base}';

    protected $description = 'Supprime un paiement d\'une créance (suivi_creances) et recalcule le montant restant. Donnez paiement_id ou --code-facture=BZFA10256 (si un seul paiement sur la créance).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $codeFactureOpt = $this->option('code-facture');

        if ($codeFactureOpt !== null && $codeFactureOpt !== '') {
            $paiementId = $this->resolvePaiementIdFromCodeFacture(trim($codeFactureOpt));
            if ($paiementId === null) {
                return 1;
            }
        } else {
            $paiementId = (int) $this->argument('paiement_id');
            if ($paiementId <= 0) {
                $this->error('Indiquez paiement_id ou --code-facture=BZFA10256');

                return 1;
            }
        }

        $paiement = Paiement::with(['suiviCreance', 'suiviCreance.facture'])->find($paiementId);
        if (! $paiement) {
            $this->error("Paiement #{$paiementId} introuvable.");

            return 1;
        }
        if (! $paiement->suivi_creance_id || ! $paiement->suiviCreance) {
            $this->error('Ce paiement n\'est pas lié à une créance (suivi_creances). Suppression non autorisée.');

            return 1;
        }

        $suiviCreance = $paiement->suiviCreance;
        $facture = $suiviCreance->facture;
        $codeFacture = $facture->code_facture ?? 'N/A';
        $montantSupprime = (float) $paiement->montant;
        $ref = $paiement->reference ?? '-';

        $this->info("Paiement #{$paiementId} : {$montantSupprime} FCFA, ref {$ref}, créance facture {$codeFacture}.");
        if ($dryRun) {
            $this->warn('Mode dry-run : aucune modification en base.');
        }

        $acompteInitial = (float) ($suiviCreance->acompte_initial ?? 0);
        $sommePaiementsRestants = (float) Paiement::where('suivi_creance_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id))
            ->where('id', '!=', $paiement->id)
            ->sum('montant');
        $totalPaye = $acompteInitial + $sommePaiementsRestants;
        $montantInitial = (float) ($suiviCreance->montant_initial ?? 0);
        $montantRestant = max(0, $montantInitial - $totalPaye);
        $pourcentagePaye = $montantInitial > 0 ? round(($totalPaye / $montantInitial) * 100, 2) : 0;

        $dernierPaiement = Paiement::where('suivi_creance_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suiviCreance->id))
            ->where('id', '!=', $paiement->id)
            ->orderByDesc('date_paiement')
            ->first();
        $dateDernierPaiement = $dernierPaiement ? $dernierPaiement->date_paiement : null;
        if ($dateDernierPaiement === null && $acompteInitial > 0) {
            $dateDernierPaiement = $suiviCreance->created_at ?? $facture->date_facture ?? null;
        }

        $this->table(
            ['Champ', 'Avant', 'Après'],
            [
                ['montant_restant', $suiviCreance->montant_restant, $montantRestant],
                ['pourcentage_paye', $suiviCreance->pourcentage_paye.'%', $pourcentagePaye.'%'],
                ['date_dernier_paiement', $suiviCreance->date_dernier_paiement?->format('Y-m-d') ?? 'null', $dateDernierPaiement ? (\Carbon\Carbon::parse($dateDernierPaiement)->format('Y-m-d')) : 'null'],
            ]
        );

        if ($dryRun) {
            $this->info('Dry-run terminé. Lancez sans --dry-run pour appliquer.');

            return 0;
        }

        DB::beginTransaction();
        try {
            $paiement->delete();

            $suiviCreance->update([
                'montant_restant' => $montantRestant,
                'pourcentage_paye' => $pourcentagePaye,
                'date_dernier_paiement' => $dateDernierPaiement,
            ]);
            $suiviCreance->updateStatut();

            if ($facture && $facture->statut === 'payée' && $montantRestant > 0) {
                $facture->update(['statut' => 'validee']);
            }

            DB::commit();

            Log::info('Paiement créance supprimé (commande)', [
                'paiement_id' => $paiementId,
                'suivi_creance_id' => $suiviCreance->id,
                'code_facture' => $codeFacture,
                'montant_supprime' => $montantSupprime,
                'nouveau_montant_restant' => $montantRestant,
            ]);

            $this->info("Paiement #{$paiementId} supprimé. Créance {$codeFacture} recalculée : reste {$montantRestant} FCFA ({$pourcentagePaye}% payé).");

            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur suppression paiement créance (commande)', [
                'paiement_id' => $paiementId,
                'error' => $e->getMessage(),
            ]);
            $this->error('Erreur : '.$e->getMessage());

            return 1;
        }
    }

    private function resolvePaiementIdFromCodeFacture(string $codeFacture): ?int
    {
        $facture = FactureVenteDirect::where('code_facture', $codeFacture)->first();
        if (! $facture) {
            $this->error("Facture avec code_facture \"{$codeFacture}\" introuvable.");

            return null;
        }
        $suivi = SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))->first();
        if (! $suivi) {
            $this->error("Aucune créance (suivi_creances) pour la facture {$codeFacture}.");

            return null;
        }
        $paiements = Paiement::where('suivi_creance_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('suivi_creances', $suivi->id))
            ->orderBy('date_paiement')
            ->get();
        if ($paiements->isEmpty()) {
            $this->error("Aucun paiement pour la créance {$codeFacture}.");

            return null;
        }
        if ($paiements->count() > 1) {
            $this->warn("Plusieurs paiements pour {$codeFacture}. Indiquez l'ID à supprimer :");
            $this->table(
                ['ID', 'Date', 'Montant', 'Référence'],
                $paiements->map(fn (Paiement $p) => [
                    $p->id,
                    $p->date_paiement?->format('Y-m-d') ?? '-',
                    number_format((float) $p->montant, 0, ',', ' ').' FCFA',
                    $p->reference ?? '-',
                ])->toArray()
            );
            $this->line('Exemple : php artisan creances:supprimer-paiement '.$paiements->first()->id);

            return null;
        }

        return (int) $paiements->first()->id;
    }
}
