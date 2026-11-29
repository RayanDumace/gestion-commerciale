<?php

namespace App\Console\Commands;

use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AttribuerCaissePaiement extends Command
{
    protected $signature = 'mouvements:attribuer-caisse-paiement
                            {paiement_id : ID du paiement (ex: 108)}
                            {--dry-run : Afficher sans modifier}
                            {--creer-si-absent : Créer un mouvement de caisse si aucun n\'est trouvé}';

    protected $description = 'Attribue la caisse de l\'agence de la facture au(x) mouvement(s) du paiement (pour BZFA20545, CITY CENTER, etc.)';

    public function handle(): int
    {
        $paiementId = (int) $this->argument('paiement_id');
        $dryRun = $this->option('dry-run');

        $paiement = Paiement::with(['facture', 'factureVenteDirect', 'suiviCreance.facture', 'modePaiement'])->find($paiementId);
        if (! $paiement) {
            $this->error("Paiement #{$paiementId} introuvable.");

            return 1;
        }

        $agenceId = null;
        $codeFacture = null;
        if ($paiement->facture_id && $paiement->facture) {
            $agenceId = $paiement->facture->agence_id ? (int) $paiement->facture->agence_id : null;
            $codeFacture = $paiement->facture->code_facture;
        } elseif ($paiement->facture_vente_direct_id && $paiement->factureVenteDirect) {
            $agenceId = $paiement->factureVenteDirect->agence_id ? (int) $paiement->factureVenteDirect->agence_id : null;
            $codeFacture = $paiement->factureVenteDirect->code_facture;
        } elseif ($paiement->suivi_creance_id && $paiement->suiviCreance && $paiement->suiviCreance->facture) {
            $f = $paiement->suiviCreance->facture;
            $agenceId = $f->agence_id ? (int) $f->agence_id : null;
            $codeFacture = $f->code_facture;
        }

        if ($agenceId === null || $codeFacture === null) {
            $this->error('Impossible de déterminer l\'agence ou le code facture pour ce paiement.');

            return 1;
        }

        $caisse = Caisse::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId))->where('statut', 'active')->first();
        if (! $caisse) {
            $this->error("Aucune caisse active pour l'agence {$agenceId}. Vérifiez la configuration des caisses.");

            return 1;
        }

        $caissier = Caissier::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id))->where('statut', 'actif')->first()
            ?? Caissier::where('statut', 'actif')->first();
        if (! $caissier) {
            $this->error('Aucun caissier actif.');

            return 1;
        }

        $datePaiement = $paiement->date_paiement instanceof \DateTimeInterface
            ? $paiement->date_paiement->format('Y-m-d')
            : \Carbon\Carbon::parse($paiement->date_paiement)->format('Y-m-d');
        $montant = (float) $paiement->montant;

        $refPaiement = trim((string) ($paiement->reference ?? ''));

        // 1) Recherche par document (code facture, avec ou sans espace) + date + montant + motif créance
        $mouvements = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])
            ->where(function ($q) use ($codeFacture) {
                $q->where('document', $codeFacture)
                    ->orWhere('document', 'like', '%'.str_replace(' ', '%', $codeFacture).'%')
                    ->orWhere('document', 'like', '%'.preg_replace('/\s+/', '', $codeFacture).'%');
            })
            ->whereDate('date_operation', $datePaiement)
            ->whereRaw('ABS(montant - ?) < 0.02', [$montant])
            ->where(function ($q) {
                $q->where('description', 'like', '%Encaissement créance%')->orWhere('motif', 'like', '%créance%');
            })
            ->get();

        // 2) Si aucun : même critères sans motif "créance", avec date ±1 jour (fuseau)
        if ($mouvements->isEmpty()) {
            $dateDebut = \Carbon\Carbon::parse($datePaiement)->subDay()->format('Y-m-d');
            $dateFin = \Carbon\Carbon::parse($datePaiement)->addDay()->format('Y-m-d');
            $mouvements = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])
                ->where(function ($q) use ($codeFacture) {
                    $q->where('document', $codeFacture)
                        ->orWhere('document', 'like', '%'.preg_replace('/\s+/', '', $codeFacture).'%');
                })
                ->whereBetween('date_operation', [$dateDebut.' 00:00:00', $dateFin.' 23:59:59'])
                ->whereRaw('ABS(montant - ?) < 0.02', [$montant])
                ->limit(1)
                ->get();
        }

        // 3) Si aucun : recherche par référence (ex. "1234" ou "MC-1234") + date ±1 jour + montant
        if ($mouvements->isEmpty() && $refPaiement !== '') {
            $dateDebut = \Carbon\Carbon::parse($datePaiement)->subDay()->format('Y-m-d');
            $dateFin = \Carbon\Carbon::parse($datePaiement)->addDay()->format('Y-m-d');
            $mouvements = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])
                ->where('caisse_uuid', '!=', $caisse->uuid)
                ->whereBetween('date_operation', [$dateDebut.' 00:00:00', $dateFin.' 23:59:59'])
                ->whereRaw('ABS(montant - ?) < 0.02', [$montant])
                ->where(function ($q) use ($refPaiement) {
                    $q->where('reference', $refPaiement)
                        ->orWhere('reference', 'like', $refPaiement.'-%')
                        ->orWhere('reference', 'like', '%'.$refPaiement.'%');
                })
                ->limit(1)
                ->get();
        }

        if ($mouvements->isEmpty()) {
            $creerSiAbsent = $this->option('creer-si-absent');
            if ($creerSiAbsent) {
                if ($dryRun) {
                    $this->info("Aucun mouvement trouvé pour le paiement #{$paiementId} ({$codeFacture}). Un mouvement serait créé (dry-run).");

                    return 0;
                }
                $mouvement = $this->creerMouvementPourPaiement($paiement, $codeFacture, $caisse, $caissier);
                if ($mouvement) {
                    $this->info('Paiement #'.$paiementId.' : '.$codeFacture.', '.number_format($montant, 0, ',', ' ').' FCFA.');
                    $this->info('Mouvement #'.$mouvement->id.' créé et attribué à la caisse « '.$caisse->nom_caisse.' ».');

                    return 0;
                }
                $this->error('Impossible de créer le mouvement.');

                return 1;
            }
            $this->warn("Aucun mouvement trouvé pour le paiement #{$paiementId} (document={$codeFacture}, ref={$refPaiement}, date={$datePaiement}, montant={$montant}).");

            return 0;
        }

        $this->info('Paiement #'.$paiementId.' : '.$codeFacture.', '.number_format($montant, 0, ',', ' ').' FCFA.');
        $this->info(count($mouvements).' mouvement(s) trouvé(s). Attribution vers la caisse « '.$caisse->nom_caisse.' » (agence '.$agenceId.').');

        if ($dryRun) {
            foreach ($mouvements as $m) {
                $this->line('  Mouvement #'.$m->id.' -> '.$caisse->nom_caisse);
            }
            $this->info('Dry-run : relancez sans --dry-run pour appliquer.');

            return 0;
        }

        DB::beginTransaction();
        try {
            foreach ($mouvements as $m) {
                $mMontant = (float) $m->montant;
                $ancienneCaisse = $m->caisse;
                if ($ancienneCaisse && $ancienneCaisse->id != $caisse->id) {
                    $ancienneCaisse->solde_actuel -= $mMontant;
                    $ancienneCaisse->save();
                    $caisse->solde_actuel += $mMontant;
                    $caisse->save();
                    $caisse->refresh();
                }
                $m->update([
                    'caisse_id' => $caisse->id,

                    'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
                    'caissier_id' => $caissier->id,

                    'caissier_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caissier->id),
                ]);
                $this->line('  Mouvement #'.$m->id.' -> '.$caisse->nom_caisse);
            }
            DB::commit();
            $this->info('Caisse attribuée avec succès.');
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error($e->getMessage());

            return 1;
        }

        return 0;
    }

    /**
     * Crée un MouvementCaisse pour un paiement (caisse et caissier déjà déterminés).
     * Retourne le mouvement créé ou null en cas d'erreur.
     */
    private function creerMouvementPourPaiement(Paiement $paiement, string $codeFacture, Caisse $caisse, Caissier $caissier): ?MouvementCaisse
    {
        $nomClient = 'N/A';
        if ($paiement->facture_id && $paiement->facture) {
            $nomClient = $paiement->facture->client->nom ?? $paiement->facture->acheteur ?? 'N/A';
        } elseif ($paiement->facture_vente_direct_id && $paiement->factureVenteDirect) {
            $nomClient = $paiement->factureVenteDirect->client->nom ?? $paiement->factureVenteDirect->acheteur ?? 'N/A';
        } elseif ($paiement->suivi_creance_id && $paiement->suiviCreance && $paiement->suiviCreance->client) {
            $nomClient = $paiement->suiviCreance->client->nom ?? 'N/A';
        } elseif ($paiement->suivi_creance_id && $paiement->suiviCreance && $paiement->suiviCreance->facture) {
            $nomClient = $paiement->suiviCreance->facture->acheteur ?? 'N/A';
        }
        $mode = $paiement->modePaiement ? $paiement->modePaiement->libelle : 'N/A';
        $description = sprintf('Encaissement créance - Facture %s - Client: %s - Mode: %s', $codeFacture, $nomClient, $mode);

        $reference = trim((string) ($paiement->reference ?? ''));
        if ($reference !== '') {
            $baseRef = $reference;
            $reference = $baseRef;
            $n = 0;
            while (MouvementCaisse::where('reference', $reference)->exists() && $n < 100) {
                $reference = $baseRef.'-'.strtoupper(substr(uniqid('', true), -8));
                $n++;
            }
            if (MouvementCaisse::where('reference', $reference)->exists()) {
                $reference = MouvementCaisse::genererReference();
            }
        } else {
            $reference = MouvementCaisse::genererReference();
        }

        return MouvementCaisse::create([
            'caisse_id' => $caisse->id,

            'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),

            'type_mouvement' => 'entree',
            'montant' => $paiement->montant,
            'description' => $description,
            'caissier_id' => $caissier->id,

            'caissier_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caissier->id),

            'date_operation' => \Carbon\Carbon::parse($paiement->date_paiement),
            'reference' => $reference,
            'statut' => 'valide',
            'motif' => 'Encaissement paiement de créance (rattrapage)',
            'document' => $codeFacture,
        ]);
    }
}
