<?php

namespace App\Console\Commands;

use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreerMouvementsCaissePourDate extends Command
{
    protected $signature = 'paiements:creer-mouvements-pour-date
                            {date : Date des paiements (Y-m-d, ex: 2026-03-04)}
                            {--dry-run : Ne pas créer, afficher seulement}
                            {--caisse_id= : ID caisse (sinon première caisse active de l\'agence)}';

    protected $description = 'Crée les mouvements de caisse manquants pour tous les paiements d\'une date donnée';

    public function handle(): int
    {
        $date = $this->argument('date');
        $dryRun = $this->option('dry-run');
        $caisseIdForced = $this->option('caisse_id') ? (int) $this->option('caisse_id') : null;

        $paiements = Paiement::with(['facture', 'factureVenteDirect', 'suiviCreance.facture', 'modePaiement'])
            ->whereDate('date_paiement', $date)
            ->orderBy('id')
            ->get();

        if ($paiements->isEmpty()) {
            $this->warn("Aucun paiement trouvé pour la date {$date}.");

            return 0;
        }

        $this->info(count($paiements).' paiement(s) trouvé(s) pour le '.$date.'.');

        $created = 0;
        $mouvementIdsUtilises = [];
        if (! $dryRun) {
            DB::beginTransaction();
        }
        try {
            foreach ($paiements as $paiement) {
                $codeFacture = $this->getCodeFacture($paiement);
                if ($codeFacture === null) {
                    $this->line("  Paiement #{$paiement->id} ignoré (pas de code facture).");

                    continue;
                }
                if ($this->mouvementExiste($paiement, $codeFacture, $mouvementIdsUtilises)) {
                    $this->line('  Paiement #'.$paiement->id.' '.$codeFacture.' : déjà un mouvement.');

                    continue;
                }
                $ok = $this->creerMouvement($paiement, $codeFacture, $caisseIdForced, $dryRun);
                if ($ok) {
                    $created++;
                    $this->line('  Paiement #'.$paiement->id.' '.$codeFacture.' '.number_format((float) $paiement->montant, 0, ',', ' ').' FCFA -> mouvement '.($dryRun ? 'à créer' : 'créé'));
                } else {
                    $this->line('  Paiement #'.$paiement->id.' : impossible (caisse/caissier introuvable).');
                }
            }
            if (! $dryRun) {
                DB::commit();
            }
            $this->info($dryRun ? "Dry-run : {$created} mouvement(s) seraient créé(s)." : "{$created} mouvement(s) créé(s).");
        } catch (\Throwable $e) {
            if (! $dryRun) {
                DB::rollBack();
            }
            $this->error($e->getMessage());

            return 1;
        }

        return 0;
    }

    private function getCodeFacture(Paiement $p): ?string
    {
        if ($p->facture_id && $p->facture) {
            return $p->facture->code_facture ?? null;
        }
        if ($p->facture_vente_direct_id && $p->factureVenteDirect) {
            return $p->factureVenteDirect->code_facture ?? null;
        }
        if ($p->suivi_creance_id && $p->suiviCreance && $p->suiviCreance->facture) {
            return $p->suiviCreance->facture->code_facture ?? null;
        }

        return null;
    }

    /** Un mouvement ne couvre qu'un seul paiement (référence partagée possible). */
    private function mouvementExiste(Paiement $p, string $codeFacture, array &$usedIds): bool
    {
        $montant = (float) $p->montant;
        $date = $p->date_paiement instanceof \DateTimeInterface
            ? Carbon::parse($p->date_paiement)->format('Y-m-d')
            : Carbon::parse($p->date_paiement)->format('Y-m-d');
        $ref = trim((string) ($p->reference ?? ''));

        if ($ref !== '') {
            $mv = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])
                ->where('reference', $ref)
                ->first();
            if ($mv && ! in_array($mv->id, $usedIds, true)) {
                $usedIds[] = $mv->id;

                return true;
            }
            foreach (MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])->where('reference', 'like', $ref.'-%')->get() as $mv) {
                if (! in_array($mv->id, $usedIds, true)) {
                    $usedIds[] = $mv->id;

                    return true;
                }
            }
        }

        $q = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])
            ->where('document', $codeFacture)
            ->whereDate('date_operation', $date)
            ->whereRaw('ABS(montant - ?) < 0.02', [$montant])
            ->where(function ($qb) {
                $qb->where('description', 'like', '%Encaissement créance%')->orWhere('motif', 'like', '%créance%');
            });
        if ($usedIds !== []) {
            $q->whereNotIn('id', $usedIds);
        }
        $mv = $q->first();
        if ($mv) {
            $usedIds[] = $mv->id;

            return true;
        }

        return false;
    }

    private function creerMouvement(Paiement $p, string $codeFacture, ?int $caisseIdForced, bool $dryRun): bool
    {
        $agenceId = null;
        if ($p->facture_id && $p->facture) {
            $agenceId = $p->facture->agence_id ? (int) $p->facture->agence_id : null;
        } elseif ($p->facture_vente_direct_id && $p->factureVenteDirect) {
            $agenceId = $p->factureVenteDirect->agence_id ? (int) $p->factureVenteDirect->agence_id : null;
        } elseif ($p->suivi_creance_id && $p->suiviCreance && $p->suiviCreance->facture) {
            $agenceId = $p->suiviCreance->facture->agence_id ? (int) $p->suiviCreance->facture->agence_id : null;
        }
        if ($agenceId === null) {
            return false;
        }

        if ($caisseIdForced) {
            $caisse = Caisse::where('id', $caisseIdForced)->where('statut', 'active')->first();
        } else {
            $caisse = Caisse::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId))->where('statut', 'active')->first();
        }
        if (! $caisse) {
            return false;
        }

        $caissier = Caissier::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id))->where('statut', 'actif')->first()
            ?? Caissier::where('statut', 'actif')->first();
        if (! $caissier) {
            return false;
        }

        $nomClient = 'N/A';
        if ($p->facture_id && $p->facture) {
            $nomClient = $p->facture->client->nom ?? $p->facture->acheteur ?? 'N/A';
        } elseif ($p->facture_vente_direct_id && $p->factureVenteDirect) {
            $nomClient = $p->factureVenteDirect->client->nom ?? $p->factureVenteDirect->acheteur ?? 'N/A';
        } elseif ($p->suivi_creance_id && $p->suiviCreance && $p->suiviCreance->client) {
            $nomClient = $p->suiviCreance->client->nom ?? 'N/A';
        }
        $mode = $p->modePaiement ? $p->modePaiement->libelle : 'N/A';
        $description = sprintf('Encaissement créance - Facture %s - Client: %s - Mode: %s', $codeFacture, $nomClient, $mode);

        $reference = trim((string) ($p->reference ?? ''));
        if ($reference !== '' && MouvementCaisse::where('reference', $reference)->exists()) {
            $reference = $reference.'-'.strtoupper(substr(uniqid(), -6));
        } elseif ($reference === '') {
            $reference = MouvementCaisse::genererReference();
        }

        if ($dryRun) {
            return true;
        }

        MouvementCaisse::create([
            'caisse_id' => $caisse->id,

            'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
            'type_mouvement' => 'entree',
            'montant' => $p->montant,
            'description' => $description,
            'caissier_id' => $caissier->id,

            'caissier_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caissier->id),
            'date_operation' => Carbon::parse($p->date_paiement),
            'reference' => $reference,
            'statut' => 'valide',
            'motif' => 'Encaissement paiement de créance (rattrapage)',
            'document' => $codeFacture,
        ]);

        return true;
    }
}
