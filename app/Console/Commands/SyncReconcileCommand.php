<?php

namespace App\Console\Commands;

use App\Services\Sync\SyncService;
use Illuminate\Console\Command;

class SyncReconcileCommand extends Command
{
    protected $signature = 'sync:reconcile {--passes=3 : Nombre maximal de passes push/pull}';

    protected $description = 'Réconciliation bidirectionnelle complète: snapshot distant + push complet local + résolutions FK';

    public function handle(SyncService $syncService): int
    {
        $passes = max(1, (int) $this->option('passes'));

        try {
            $result = $syncService->reconcile($passes);
            $this->info('Réconciliation terminée.');
            $this->line('Snapshot: '.json_encode($result['snapshot']));
            $this->line('Queued: '.($result['queued'] ?? 0));
            $this->line('Passes push: '.count($result['pushes'] ?? []));
            $this->line('Passes pull: '.count($result['pulls'] ?? []));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Réconciliation échouée: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
