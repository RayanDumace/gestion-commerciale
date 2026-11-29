<?php

namespace App\Console\Commands;

use App\Services\Sync\SyncService;
use Illuminate\Console\Command;

class SyncDatabaseCommand extends Command
{
    protected $signature = 'sync:run {--push : Pousser les changements locaux} {--pull : Récupérer les changements distants}';

    protected $description = 'Synchronise la base locale avec la base distante (push/pull)';

    public function handle(SyncService $syncService): int
    {
        $push = $this->option('push');
        $pull = $this->option('pull');

        if (! $push && ! $pull) {
            $push = true;
            $pull = true;
        }

        try {
            if ($push) {
                $result = $syncService->push();
                $this->info('Push: '.($result['pushed'] ?? 0).' changement(s) envoyé(s).');
            }

            if ($pull) {
                $result = $syncService->pull();
                $this->info('Pull: '.($result['pulled'] ?? 0).' changement(s) appliqué(s), '.($result['conflicts'] ?? 0).' conflit(s), '.($result['pending'] ?? 0).' en attente.');
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Synchronisation échouée: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
