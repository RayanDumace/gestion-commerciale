<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RegenerateActivityLogCodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:regenerate-codes 
                          {--force : Forcer la régénération de tous les codes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Générer les codes pour les logs d\'activité existants';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');

        $this->info('🔄 Génération des codes pour les logs d\'activité...');

        try {
            // Récupérer les logs sans code ou tous si --force
            $query = ActivityLog::query();
            
            if (!$force) {
                $query->whereNull('code');
            }

            $logs = $query->get();
            $total = $logs->count();

            if ($total === 0) {
                $this->info('✅ Tous les logs ont déjà un code.');
                return Command::SUCCESS;
            }

            $this->info("📊 {$total} logs à traiter...");

            $progressBar = $this->output->createProgressBar($total);
            $progressBar->start();

            $success = 0;
            $errors = 0;

            DB::beginTransaction();

            foreach ($logs as $log) {
                try {
                    $code = ActivityLog::generateCode($log);
                    $log->code = $code;
                    $log->saveQuietly();
                    $success++;
                } catch (\Exception $e) {
                    $errors++;
                    $this->newLine();
                    $this->error("❌ Erreur pour le log ID {$log->id}: " . $e->getMessage());
                }
                $progressBar->advance();
            }

            DB::commit();

            $progressBar->finish();
            $this->newLine(2);

            $this->info("✅ Codes générés avec succès !");
            $this->info("📊 Statistiques :");
            $this->info("   - Succès : {$success}");
            if ($errors > 0) {
                $this->warn("   - Erreurs : {$errors}");
            }

            // Afficher quelques exemples
            $this->newLine();
            $this->info("📋 Exemples de codes générés :");
            $examples = ActivityLog::whereNotNull('code')->take(5)->get();
            foreach ($examples as $example) {
                $userName = $example->user ? $example->user->name : 'Anonyme';
                $this->line("   Code: {$example->code} - User: {$userName} - Action: {$example->action}");
            }

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Erreur : " . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}

