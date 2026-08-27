<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearActivityLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:clear 
                          {--days= : Supprimer les logs plus anciens que X jours}
                          {--all : Supprimer tous les logs}
                          {--force : Forcer la suppression sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Vider la table activity_logs';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = $this->option('days');
        $all = $this->option('all');
        $force = $this->option('force');

        // Compter le nombre total de logs avant suppression
        $totalLogs = ActivityLog::count();

        if ($totalLogs === 0) {
            $this->info('✅ La table activity_logs est déjà vide.');
            return Command::SUCCESS;
        }

        // Déterminer le nombre de logs à supprimer
        if ($days) {
            $query = ActivityLog::where('performed_at', '<', now()->subDays($days));
            $logsToDelete = $query->count();
            $message = "Vous allez supprimer {$logsToDelete} logs datant de plus de {$days} jours (sur {$totalLogs} au total).";
        } elseif ($all) {
            $logsToDelete = $totalLogs;
            $message = "Vous allez supprimer TOUS les {$totalLogs} logs d'activité.";
        } else {
            $this->error('❌ Vous devez spécifier --all ou --days=X');
            $this->info('Exemples :');
            $this->info('  php artisan logs:clear --all            (supprimer tous les logs)');
            $this->info('  php artisan logs:clear --days=30        (supprimer les logs de +30 jours)');
            $this->info('  php artisan logs:clear --all --force    (sans confirmation)');
            return Command::FAILURE;
        }

        if ($logsToDelete === 0) {
            $this->info("✅ Aucun log à supprimer.");
            return Command::SUCCESS;
        }

        // Demander confirmation si --force n'est pas utilisé
        if (!$force) {
            $this->warn($message);
            if (!$this->confirm('Êtes-vous sûr de vouloir continuer ?', false)) {
                $this->info('❌ Opération annulée.');
                return Command::SUCCESS;
            }
        }

        // Supprimer les logs
        $this->info('🔄 Suppression en cours...');
        
        try {
            DB::beginTransaction();

            if ($days) {
                ActivityLog::where('performed_at', '<', now()->subDays($days))->delete();
            } else {
                ActivityLog::truncate();
            }

            DB::commit();

            $this->info("✅ {$logsToDelete} logs ont été supprimés avec succès !");
            
            // Afficher les statistiques restantes
            $remainingLogs = ActivityLog::count();
            if ($remainingLogs > 0) {
                $this->info("📊 Logs restants : {$remainingLogs}");
            } else {
                $this->info("📊 La table activity_logs est maintenant vide.");
            }

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Erreur lors de la suppression : " . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}

