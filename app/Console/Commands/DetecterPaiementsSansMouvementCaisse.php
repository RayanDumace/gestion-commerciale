<?php

namespace App\Console\Commands;

use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\Facture;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DetecterPaiementsSansMouvementCaisse extends Command
{
    protected $signature = 'paiements:detecter-sans-mouvement-caisse
                            {--export= : Chemin du fichier CSV pour exporter la liste}
                            {--creer-mouvements : Créer les mouvements de caisse manquants pour chaque paiement détecté}
                            {--dry-run : Afficher ce qui serait fait sans créer les mouvements}
                            {--caisse_id= : ID de la caisse à utiliser (sinon première caisse active de l\'agence de la facture)}
                            {--limit= : Nombre max de mouvements à créer (pour test)}
                            {--date= : Filtrer par date de paiement (Y-m-d, ex: 2026-03-04)}
                            {--code_facture= : Filtrer par code facture (contient la chaîne)}
                            {--show-skipped : Afficher les paiements ignorés (code facture introuvable)}';

    protected $description = 'Parcourt les tables paiements et mouvements_caisse et liste les paiements (créances) qui n\'ont pas de mouvement de caisse correspondant';

    public function handle(): int
    {
        $this->info('Récupération des paiements (créances)...');

        $query = Paiement::with(['facture', 'factureVenteDirect', 'suiviCreance.facture'])
            ->where(function ($q) {
                $q->whereNotNull('facture_vente_direct_uuid')
                    ->orWhereNotNull('suivi_creance_uuid')
                    ->orWhereNotNull('facture_uuid');
            });
        $dateFilter = $this->option('date');
        if ($dateFilter !== null && $dateFilter !== '') {
            $query->whereDate('date_paiement', $dateFilter);
        }
        $paiements = $query->orderBy('date_paiement', 'desc')->get();

        $codeFactureFilter = $this->option('code_facture');
        $showSkipped = $this->option('show-skipped');
        $skipped = [];

        $sansMouvement = [];
        $referenceMouvements = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])
            ->pluck('id', 'reference')
            ->toArray();
        // Chaque mouvement ne peut couvrir qu'un seul paiement (évite faux négatifs quand 2 paiements ont la même réf. ou même facture/date/montant)
        $mouvementIdsUtilises = [];

        foreach ($paiements as $paiement) {
            $codeFacture = $this->getCodeFacture($paiement);
            if ($codeFacture === null) {
                if ($showSkipped) {
                    $skipped[] = [
                        'id' => $paiement->id,
                        'reference' => $paiement->reference ?? '-',
                        'date' => $paiement->date_paiement instanceof \DateTimeInterface
                            ? Carbon::parse($paiement->date_paiement)->format('Y-m-d')
                            : $paiement->date_paiement,
                        'montant' => (float) $paiement->montant,
                        'facture_id' => $paiement->facture_id,
                        'fvd_id' => $paiement->facture_vente_direct_id,
                        'suivi_creance_id' => $paiement->suivi_creance_id,
                    ];
                }

                continue;
            }
            if ($codeFactureFilter !== null && $codeFactureFilter !== '' && ! str_contains((string) $codeFacture, $codeFactureFilter)) {
                continue;
            }

            $aUnMouvement = $this->paiementAMouvementCaisse($paiement, $codeFacture, $referenceMouvements, $mouvementIdsUtilises);
            if (! $aUnMouvement) {
                $clientNom = $this->getClientNom($paiement);
                $sansMouvement[] = [
                    'paiement_id' => $paiement->id,
                    'reference' => $paiement->reference ?? '-',
                    'code_facture' => $codeFacture,
                    'client_nom' => $clientNom,
                    'montant' => (float) $paiement->montant,
                    'date_paiement' => $paiement->date_paiement instanceof \DateTimeInterface
                        ? Carbon::parse($paiement->date_paiement)->format('Y-m-d')
                        : $paiement->date_paiement,
                    'source' => $paiement->facture_id ? 'facture' : ($paiement->suivi_creance_id ? 'suivi_creance' : 'facture_vente_direct'),
                ];
            }
        }

        if ($showSkipped && ! empty($skipped)) {
            $this->newLine();
            $this->warn(sprintf('%d paiement(s) ignoré(s) (code facture introuvable) :', count($skipped)));
            $this->table(
                ['ID', 'Référence', 'Date', 'Montant (FCFA)', 'facture_id', 'fvd_id', 'suivi_creance_id'],
                array_map(fn ($r) => [
                    $r['id'],
                    $r['reference'],
                    $r['date'],
                    number_format($r['montant'], 0, ',', ' '),
                    $r['facture_id'] ?? '-',
                    $r['fvd_id'] ?? '-',
                    $r['suivi_creance_id'] ?? '-',
                ], $skipped)
            );
        }

        if (empty($sansMouvement)) {
            $this->info('Tous les paiements (créances) considérés ont un mouvement de caisse correspondant.');

            return 0;
        }

        $this->newLine();
        $this->warn(sprintf('%d paiement(s) sans mouvement de caisse détecté(s) :', count($sansMouvement)));
        $this->newLine();

        $rows = array_map(function ($r) {
            return [
                $r['paiement_id'],
                $r['reference'],
                $r['code_facture'],
                $r['client_nom'],
                number_format($r['montant'], 0, ',', ' '),
                $r['date_paiement'],
                $r['source'],
            ];
        }, $sansMouvement);

        $this->table(
            ['ID Paiement', 'Référence', 'Code facture', 'Client', 'Montant (FCFA)', 'Date', 'Source'],
            $rows
        );

        $exportPath = $this->option('export');
        if ($exportPath) {
            $this->exporterCsv($sansMouvement, $exportPath);
            $this->info("Liste exportée dans : {$exportPath}");
        }

        if ($this->option('creer-mouvements') && ! empty($sansMouvement)) {
            $ids = array_column($sansMouvement, 'paiement_id');
            $limit = $this->option('limit');
            if ($limit !== null && $limit !== '') {
                $ids = array_slice($ids, 0, (int) $limit);
            }
            $dryRun = $this->option('dry-run');
            if ($dryRun) {
                $this->warn('Mode dry-run : aucun mouvement ne sera créé.');
            }
            if (! $dryRun && ! $this->confirm('Créer '.count($ids).' mouvement(s) de caisse manquant(s) ?')) {
                return 0;
            }
            $caisseIdForced = $this->option('caisse_id') ? (int) $this->option('caisse_id') : null;
            $paiements = Paiement::with(['facture', 'factureVenteDirect', 'suiviCreance.facture', 'modePaiement'])
                ->whereIn('id', $ids)
                ->orderBy('date_paiement', 'desc')
                ->get();
            $created = 0;
            if (! $dryRun) {
                DB::beginTransaction();
            }
            try {
                foreach ($paiements as $paiement) {
                    $ok = $this->creerMouvementPourPaiement($paiement, $caisseIdForced, $dryRun);
                    if ($ok) {
                        $created++;
                        if ($dryRun) {
                            $code = $this->getCodeFacture($paiement);
                            $this->line('  [dry-run] Paiement #'.$paiement->id.' '.($code ?? '').' -> '.number_format((float) $paiement->montant, 0, ',', ' ').' FCFA');
                        }
                    }
                }
                if ($dryRun) {
                    $this->info("Dry-run : {$created} mouvement(s) auraient été créé(s).");
                } else {
                    DB::commit();
                    $this->info("{$created} mouvement(s) de caisse créé(s).");
                }
            } catch (\Throwable $e) {
                if (! $dryRun) {
                    DB::rollBack();
                }
                $this->error('Erreur : '.$e->getMessage());

                return 1;
            }
        }

        return 0;
    }

    /**
     * Crée un MouvementCaisse pour un paiement qui n'en a pas.
     * Retourne true si créé ou en dry-run, false en cas d'erreur (ex. pas de caisse/caissier).
     */
    private function creerMouvementPourPaiement(Paiement $paiement, ?int $caisseIdForced, bool $dryRun): bool
    {
        $agenceId = $this->getAgenceIdFromPaiement($paiement);
        if ($agenceId === null) {
            $this->warn("  Paiement #{$paiement->id} : impossible de déterminer l'agence (facture/FVD non trouvée). Ignoré.");

            return false;
        }

        if ($caisseIdForced) {
            $caisse = Caisse::where('id', $caisseIdForced)->where('statut', 'active')->first();
            if (! $caisse) {
                $this->warn("  Paiement #{$paiement->id} : caisse ID {$caisseIdForced} introuvable ou inactive. Ignoré.");

                return false;
            }
        } else {
            $caisse = Caisse::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId))->where('statut', 'active')->first();
            if (! $caisse) {
                $this->warn("  Paiement #{$paiement->id} : aucune caisse active pour l'agence {$agenceId}. Ignoré.");

                return false;
            }
        }

        $caissier = Caissier::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id))->where('statut', 'actif')->first();
        if (! $caissier) {
            $caissier = Caissier::where('statut', 'actif')->first();
        }
        if (! $caissier) {
            $this->warn("  Paiement #{$paiement->id} : aucun caissier actif trouvé. Ignoré.");

            return false;
        }

        $codeFacture = $this->getCodeFacture($paiement);
        $nomClient = $this->getClientNom($paiement);
        $modePaiement = $paiement->modePaiement;
        $libelleMode = $modePaiement ? $modePaiement->libelle : 'N/A';
        $description = sprintf(
            'Encaissement créance - Facture %s - Client: %s - Mode: %s',
            $codeFacture ?? 'N/A',
            $nomClient,
            $libelleMode
        );

        $reference = trim((string) ($paiement->reference ?? ''));
        if ($reference !== '') {
            if (MouvementCaisse::where('reference', $reference)->exists()) {
                $reference = $reference.'-'.strtoupper(substr(uniqid(), -6));
            }
        } else {
            $reference = MouvementCaisse::genererReference();
        }

        if ($dryRun) {
            return true;
        }

        MouvementCaisse::create([
            'caisse_id' => $caisse->id,

            'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
            'type_mouvement' => 'entree',
            'montant' => $paiement->montant,
            'description' => $description,
            'caissier_id' => $caissier->id,

            'caissier_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caissier->id),
            'date_operation' => Carbon::parse($paiement->date_paiement),
            'reference' => $reference,
            'statut' => 'valide',
            'motif' => 'Encaissement paiement de créance (rattrapage)',
            'document' => $codeFacture,
        ]);

        return true;
    }

    private function getAgenceIdFromPaiement(Paiement $paiement): ?int
    {
        if ($paiement->facture_id && $paiement->facture) {
            return $paiement->facture->agence_id ? (int) $paiement->facture->agence_id : null;
        }
        if ($paiement->facture_vente_direct_id && $paiement->factureVenteDirect) {
            return $paiement->factureVenteDirect->agence_id ? (int) $paiement->factureVenteDirect->agence_id : null;
        }
        if ($paiement->suivi_creance_id && $paiement->suiviCreance && $paiement->suiviCreance->facture) {
            $f = $paiement->suiviCreance->facture;

            return $f->agence_id ? (int) $f->agence_id : null;
        }

        return null;
    }

    private function getCodeFacture(Paiement $paiement): ?string
    {
        if ($paiement->facture_id && $paiement->facture) {
            return $paiement->facture->code_facture ?? null;
        }
        if ($paiement->facture_vente_direct_id && $paiement->factureVenteDirect) {
            return $paiement->factureVenteDirect->code_facture ?? null;
        }
        if ($paiement->suivi_creance_id && $paiement->suiviCreance && $paiement->suiviCreance->facture) {
            return $paiement->suiviCreance->facture->code_facture ?? null;
        }

        return null;
    }

    private function getClientNom(Paiement $paiement): string
    {
        if ($paiement->facture_id && $paiement->facture) {
            $c = $paiement->facture->client ?? null;

            return $c ? $c->nom : ($paiement->facture->acheteur ?? 'N/A');
        }
        if ($paiement->facture_vente_direct_id && $paiement->factureVenteDirect) {
            $c = $paiement->factureVenteDirect->client ?? null;

            return $c ? $c->nom : ($paiement->factureVenteDirect->acheteur ?? 'N/A');
        }
        if ($paiement->suivi_creance_id && $paiement->suiviCreance) {
            $c = $paiement->suiviCreance->client ?? null;
            if ($c) {
                return $c->nom;
            }
            $f = $paiement->suiviCreance->facture ?? null;

            return $f ? ($f->acheteur ?? 'N/A') : 'N/A';
        }

        return 'N/A';
    }

    /**
     * Vérifie si ce paiement a un mouvement de caisse correspondant.
     * Chaque mouvement ne peut être associé qu'à un seul paiement (évite qu'un même mouvement "couvre" plusieurs paiements).
     * Correspondance : même référence, ou (document = code_facture, même montant, même date, motif/description créance).
     */
    private function paiementAMouvementCaisse(Paiement $paiement, string $codeFacture, array $referenceMouvements, array &$usedMouvementIds): bool
    {
        $ref = trim((string) ($paiement->reference ?? ''));
        if ($ref !== '') {
            $mouvementId = $referenceMouvements[$ref] ?? null;
            if ($mouvementId !== null && ! in_array($mouvementId, $usedMouvementIds, true)) {
                $usedMouvementIds[] = $mouvementId;

                return true;
            }
            // Référence avec suffixe (ex: 1234-XXXXXX) stockée en caisse alors que paiement a 1234
            foreach ($referenceMouvements as $refMc => $mouvementId) {
                if ((str_starts_with($refMc, $ref.'-') || $ref === $refMc) && ! in_array($mouvementId, $usedMouvementIds, true)) {
                    $usedMouvementIds[] = $mouvementId;

                    return true;
                }
            }
        }

        $montant = (float) $paiement->montant;
        $datePaiement = $paiement->date_paiement instanceof \DateTimeInterface
            ? Carbon::parse($paiement->date_paiement)->format('Y-m-d')
            : Carbon::parse($paiement->date_paiement)->format('Y-m-d');

        $query = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement'])
            ->where('document', $codeFacture)
            ->whereDate('date_operation', $datePaiement)
            ->whereRaw('ABS(montant - ?) < 0.02', [$montant])
            ->where(function ($q) {
                $q->where('description', 'like', '%Encaissement créance%')
                    ->orWhere('motif', 'like', '%créance%');
            });
        if ($usedMouvementIds !== []) {
            $query->whereNotIn('id', $usedMouvementIds);
        }
        $mouvement = $query->first();

        if ($mouvement !== null) {
            $usedMouvementIds[] = $mouvement->id;

            return true;
        }

        return false;
    }

    private function exporterCsv(array $sansMouvement, string $path): void
    {
        $handle = fopen($path, 'w');
        if (! $handle) {
            $this->error("Impossible d'ouvrir le fichier pour écriture : {$path}");

            return;
        }
        fputcsv($handle, ['paiement_id', 'reference', 'code_facture', 'client_nom', 'montant', 'date_paiement', 'source'], ';');
        foreach ($sansMouvement as $row) {
            fputcsv($handle, [
                $row['paiement_id'],
                $row['reference'],
                $row['code_facture'],
                $row['client_nom'],
                $row['montant'],
                $row['date_paiement'],
                $row['source'],
            ], ';');
        }
        fclose($handle);
    }
}
