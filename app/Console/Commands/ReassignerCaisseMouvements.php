<?php

namespace App\Console\Commands;

use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\MouvementCaisse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReassignerCaisseMouvements extends Command
{
    protected $signature = 'mouvements:reassigner-caisse
                            {--document= : Document (code facture) à cibler, ex: BZFA20545}
                            {--date= : Date des mouvements (Y-m-d), ex: 2026-03-04}
                            {--caisse_id= : ID de la caisse de destination (obligatoire)}
                            {--dry-run : Afficher sans modifier}';

    protected $description = 'Réassigne la caisse de mouvements (pour les rendre visibles dans l\'agence de la caisse choisie)';

    public function handle(): int
    {
        $document = $this->option('document');
        $date = $this->option('date');
        $caisseId = $this->option('caisse_id');
        $dryRun = $this->option('dry-run');

        if (! $caisseId) {
            $this->error('Indiquez --caisse_id=<id> (ex: --caisse_id=9).');

            return 1;
        }

        $caisse = Caisse::find((int) $caisseId);
        if (! $caisse || $caisse->statut !== 'active') {
            $this->error("Caisse {$caisseId} introuvable ou inactive.");

            return 1;
        }

        $caissier = Caissier::where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caisse->agence_id))->where('statut', 'actif')->first()
            ?? Caissier::where('statut', 'actif')->first();
        if (! $caissier) {
            $this->error('Aucun caissier actif pour cette agence.');

            return 1;
        }

        $query = MouvementCaisse::whereIn('type_mouvement', ['entree', 'encaissement']);
        if ($document !== null && $document !== '') {
            $query->where('document', 'like', '%'.$document.'%');
        }
        if ($date !== null && $date !== '') {
            $query->whereDate('date_operation', $date);
        }
        $mouvements = $query->get();

        if ($mouvements->isEmpty()) {
            $this->warn('Aucun mouvement trouvé pour les critères donnés.');

            return 0;
        }

        $this->info(count($mouvements).' mouvement(s) trouvé(s). Réassignation vers caisse « '.$caisse->nom_caisse.' » (agence '.$caisse->agence_id.').');
        if ($dryRun) {
            foreach ($mouvements as $m) {
                $this->line('  #'.$m->id.' '.$m->document.' '.$m->date_operation->format('Y-m-d').' '.number_format((float) $m->montant, 0, ',', ' ').' FCFA');
            }
            $this->info('Dry-run : aucun changement. Relancez sans --dry-run pour appliquer.');

            return 0;
        }

        DB::beginTransaction();
        try {
            foreach ($mouvements as $m) {
                $montant = (float) $m->montant;
                $ancienneCaisse = $m->caisse;
                if ($ancienneCaisse && $ancienneCaisse->id != $caisse->id) {
                    $ancienneCaisse->solde_actuel -= $montant;
                    $ancienneCaisse->save();
                    $caisse->solde_actuel += $montant;
                    $caisse->save();
                    $caisse->refresh();
                }
                $m->update([
                    'caisse_id' => $caisse->id,

                    'caisse_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id),
                    'caissier_id' => $caissier->id,

                    'caissier_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('caissiers', $caissier->id),
                ]);
                $this->line('  #'.$m->id.' '.$m->document.' -> caisse '.$caisse->nom_caisse);
            }
            DB::commit();
            $this->info(count($mouvements).' mouvement(s) mis à jour (soldes des caisses ajustés).');
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error($e->getMessage());

            return 1;
        }

        return 0;
    }
}
