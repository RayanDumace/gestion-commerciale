<?php

namespace App\Console\Commands;

use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\ModePaiement;
use App\Models\MouvementCaisse;
use App\Models\Paiement;
use App\Models\SuiviCreance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncCreancesEncaissementsCaisse extends Command
{
    protected $signature = 'creances:sync-encaissements
                            {--fix : Créer les Paiements manquants et mettre à jour SuiviCreance}
                            {--tolerance=2.0 : Tolérance en FCFA pour considérer une créance comme soldée}';

    protected $description = 'Liste les créances encore affichées alors qu\'un encaissement caisse les couvre ; --fix pour créer les Paiements et mettre à jour le suivi';

    public function handle(): int
    {
        $fix = $this->option('fix');
        $tolerance = (float) $this->option('tolerance');

        $this->info('Récupération des encaissements caisse par document...');
        $encaissementsParDocument = $this->getEncaissementsParDocument();

        $this->info('Identification des créances (factures + suivi) encore en reste...');
        $creancesFactures = $this->getCreancesFactures($tolerance);
        $creancesSuivi = $this->getCreancesSuivi($tolerance);

        $aCorriger = [];

        foreach ($creancesFactures as $item) {
            $code = $item['code_facture'];
            $reste = $item['reste_a_payer'];
            $sommeEncaissement = $encaissementsParDocument[$code]['total'] ?? 0;
            if ($sommeEncaissement >= $reste - 1e-6) {
                $item['source'] = 'factures';
                $item['somme_encaissement'] = $sommeEncaissement;
                $item['mouvements'] = $encaissementsParDocument[$code]['mouvements'] ?? [];
                $aCorriger[] = $item;
            }
        }

        foreach ($creancesSuivi as $item) {
            $code = $item['code_facture'];
            $reste = (float) $item['montant_restant'];
            $sommeEncaissement = $encaissementsParDocument[$code]['total'] ?? 0;
            $payeSelonSuivi = (float) $item['paye_selon_suivi'];
            $sommePaiementsExistants = (float) $item['somme_paiements_existants'];
            $ecartNonEnregistre = $payeSelonSuivi - $sommePaiementsExistants;
            $casAmbigu = $sommePaiementsExistants < $tolerance
                && $payeSelonSuivi >= $tolerance
                && abs($sommeEncaissement - $payeSelonSuivi) < $tolerance;
            if ($sommeEncaissement >= $reste - 1e-6 && $ecartNonEnregistre > $tolerance && ! $casAmbigu) {
                $item['source'] = 'suivi_creances';
                $item['somme_encaissement'] = $sommeEncaissement;
                $item['mouvements'] = $encaissementsParDocument[$code]['mouvements'] ?? [];
                $aCorriger[] = $item;
            }
        }

        if (empty($aCorriger)) {
            $this->info('Aucune créance dans cette situation (encaissement caisse sans Paiement/Suivi à jour).');

            return 0;
        }

        $this->newLine();
        $this->info('Créances concernées :');
        $rows = [];
        foreach ($aCorriger as $c) {
            $rows[] = [
                $c['code_facture'],
                $c['client_nom'] ?? '-',
                $c['source'],
                isset($c['reste_a_payer']) ? number_format($c['reste_a_payer'], 0, ',', ' ') : number_format($c['montant_restant'], 0, ',', ' '),
                number_format($c['somme_encaissement'], 0, ',', ' '),
                count($c['mouvements']),
            ];
        }
        $this->table(
            ['Code facture', 'Client', 'Source', 'Reste à payer (FCFA)', 'Somme encaissements (FCFA)', 'Nb mouvements'],
            $rows
        );

        if (! $fix) {
            $this->warn('Exécutez avec --fix pour créer les Paiements et mettre à jour le suivi.');

            return 0;
        }

        if (! $this->confirm('Créer les Paiements manquants et mettre à jour les SuiviCreance ?')) {
            $this->info('Opération annulée.');

            return 0;
        }

        DB::beginTransaction();
        try {
            $created = 0;
            foreach ($aCorriger as $creance) {
                $code = $creance['code_facture'];
                $mouvements = $creance['mouvements'];
                foreach ($mouvements as $mouvement) {
                    $ref = 'MC-'.($mouvement->reference ?? $mouvement->id);
                    if (Paiement::where('reference', $ref)->exists()) {
                        continue;
                    }
                    $this->creerPaiementDepuisMouvement($mouvement, $creance);
                    $created++;
                }
            }
            DB::commit();
            $this->info("{$created} paiement(s) créé(s).");

            return 0;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Erreur : '.$e->getMessage());
            Log::error('creances:sync-encaissements --fix', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return 1;
        }
    }

    private function getEncaissementsParDocument(): array
    {
        $mouvements = MouvementCaisse::whereIn('type_mouvement', ['encaissement', 'entree'])
            ->where('statut', 'valide')
            ->whereNotNull('document')
            ->where('document', '!=', '')
            ->orderBy('date_operation')
            ->get();

        $byDoc = [];
        foreach ($mouvements as $m) {
            $doc = trim($m->document);
            if (! isset($byDoc[$doc])) {
                $byDoc[$doc] = ['total' => 0, 'mouvements' => []];
            }
            $byDoc[$doc]['total'] += (float) $m->montant;
            $byDoc[$doc]['mouvements'][] = $m;
        }

        return $byDoc;
    }

    private function getCreancesFactures(float $tolerance): array
    {
        $factures = Facture::with(['client', 'paiements', 'avoirsValides'])
            ->where('statut', 'validee')
            ->whereNotNull('date_echeance')
            ->get();

        $out = [];
        foreach ($factures as $f) {
            $reste = $f->reste_a_payer;
            if ($reste <= 0 || $reste < $tolerance) {
                continue;
            }
            $out[] = [
                'code_facture' => $f->code_facture,
                'reste_a_payer' => $reste,
                'client_nom' => $f->client ? $f->client->nom : ($f->acheteur ?? '-'),
                'facture' => $f,
            ];
        }

        return $out;
    }

    private function getCreancesSuivi(float $tolerance): array
    {
        $suivis = SuiviCreance::with(['facture.paiements', 'client'])
            ->where('montant_restant', '>', $tolerance)
            ->where('statut_suivi', '!=', 'solde')
            ->get();

        $out = [];
        foreach ($suivis as $s) {
            $facture = $s->facture;
            if (! $facture) {
                continue;
            }
            $montantInitial = (float) $s->montant_initial;
            $montantRestant = (float) $s->montant_restant;
            $sommePaiementsExistants = (float) $facture->paiements()->sum('montant');
            $payeSelonSuivi = $montantInitial - $montantRestant;
            $out[] = [
                'code_facture' => $facture->code_facture,
                'montant_initial' => $montantInitial,
                'montant_restant' => $montantRestant,
                'somme_paiements_existants' => $sommePaiementsExistants,
                'paye_selon_suivi' => $payeSelonSuivi,
                'client_nom' => $s->client ? $s->client->nom : ($facture->acheteur ?? '-'),
                'suivi_creance' => $s,
                'facture' => $facture,
            ];
        }

        return $out;
    }

    private function creerPaiementDepuisMouvement(MouvementCaisse $mouvement, array $creance): void
    {
        $document = trim($mouvement->document);
        $montant = (float) $mouvement->montant;
        $dateOperation = $mouvement->date_operation instanceof \DateTimeInterface
            ? Carbon::parse($mouvement->date_operation)
            : Carbon::parse($mouvement->date_operation);

        $facture = Facture::where('code_facture', $document)->first();
        $factureVenteDirect = null;
        if (! $facture) {
            $factureVenteDirect = FactureVenteDirect::where('code_facture', $document)->first();
            $facture = $factureVenteDirect;
        }

        if (! $facture) {
            return;
        }

        $resteAvant = $facture->reste_a_payer;
        $resteApres = max(0, $resteAvant - $montant);
        $typePaiement = $resteApres < 2.0 ? 'paiement_final' : 'paiement_partiel';

        $modePaiementId = $facture->mode_paiement_id ?? ModePaiement::where('actif', true)->first()?->id;

        $paiementData = [
            'montant' => $montant,
            'mode_paiement_id' => $modePaiementId,
            'type_paiement' => $typePaiement,
            'reste_a_payer_avant' => $resteAvant,
            'reste_a_payer_apres' => $resteApres,
            'date_paiement' => $dateOperation->format('Y-m-d'),
            'reference' => 'MC-'.($mouvement->reference ?? $mouvement->id),
            'date_validation' => now(),
            'valide_par' => 1,
            'utilisateur_id' => 1,
        ];

        if ($facture instanceof FactureVenteDirect) {
            $paiementData['facture_vente_direct_id'] = $facture->id;
            $paiementData['facture_id'] = null;
            $suiviCreance = SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))->first();
            if ($suiviCreance) {
                $paiementData['suivi_creance_id'] = $suiviCreance->id;
            }
        } else {
            $paiementData['facture_id'] = $facture->id;
            $paiementData['facture_vente_direct_id'] = null;
        }

        Paiement::create($paiementData);

        if ($facture instanceof FactureVenteDirect) {
            $suiviCreance = SuiviCreance::where('facture_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id))->first();
            if ($suiviCreance) {
                $toleranceArrondi = 2.0;
                $montantInitial = (float) $suiviCreance->montant_initial;
                $totalPaiements = (float) $facture->paiements()->sum('montant');
                $nouveauReste = max(0, $montantInitial - $totalPaiements);
                if ($nouveauReste < $toleranceArrondi) {
                    $nouveauReste = 0;
                }
                $totalPaye = $montantInitial - $nouveauReste;
                $nouveauPourcentage = $montantInitial > 0
                    ? round(($totalPaye / $montantInitial) * 100, 2)
                    : 0;
                if ($nouveauReste == 0 && $montantInitial > 0) {
                    $nouveauPourcentage = 100.00;
                }
                $suiviCreance->update([
                    'montant_restant' => $nouveauReste,
                    'pourcentage_paye' => $nouveauPourcentage,
                    'date_dernier_paiement' => $dateOperation,
                ]);
                $suiviCreance->updateStatut();
            }
        } else {
            $totalPaiements = $facture->paiements()->sum('montant');
            $facture->update([
                'avance' => $totalPaiements,
                'dernier_versement' => $montant,
                'date_dernier_versement' => $dateOperation,
            ]);
        }
    }
}
