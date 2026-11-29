<?php

namespace App\Console\Commands;

use App\Services\Sync\SyncService;
use Illuminate\Console\Command;

class SyncInitialCommand extends Command
{
    protected $signature = 'sync:initial {--push : Mettre en file toutes les données locales pour envoi} {--pull : Tirer les changements distants} {--snapshot : Tirer un snapshot complet distant} {--run : Exécuter push/pull après mise en file}';

    protected $description = 'Prépare une synchronisation initiale (bootstrap) entre local et distant';

    public function handle(SyncService $syncService): int
    {
        $push = $this->option('push');
        $pull = $this->option('pull');
        $snapshot = $this->option('snapshot');
        $run = $this->option('run');

        if (! $push && ! $pull && ! $snapshot) {
            $push = true;
        }

        try {
            if ($push) {
                $queued = $syncService->queueFullPush();
                $this->info("{$queued} enregistrement(s) mis en file pour synchronisation.");

                if ($run) {
                    $result = $syncService->push();
                    $this->info('Push: '.($result['pushed'] ?? 0).' changement(s) envoyé(s).');
                }
            }

            if ($this->option('snapshot')) {
                $result = $syncService->pullSnapshot();
                $this->info('Snapshot: '.($result['applied'] ?? 0).' enregistrement(s) appliqué(s), '.($result['pending'] ?? 0).' en attente.');
            } elseif ($pull) {
                $result = $syncService->pull();
                $this->info('Pull: '.($result['pulled'] ?? 0).' changement(s) appliqué(s), '.($result['conflicts'] ?? 0).' conflit(s), '.($result['pending'] ?? 0).' en attente.');
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Synchronisation initiale échouée: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
