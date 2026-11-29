<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;

class TestActivityLogCode extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:test-code';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tester la génération du code pour les logs d\'activité';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Test de génération du code pour les logs d\'activité');
        $this->newLine();

        // Récupérer un utilisateur existant
        $user = User::first();
        $userId = $user ? $user->id : null;

        // Créer quelques logs de test
        $testCases = [
            ['user_id' => $userId, 'action' => 'created', 'description' => 'Test 1'],
            ['user_id' => $userId, 'action' => 'updated', 'description' => 'Test 2'],
            ['user_id' => $userId, 'action' => 'deleted', 'description' => 'Test 3'],
            ['user_id' => null, 'action' => 'viewed', 'description' => 'Test 4 (sans user)'],
        ];

        $this->info('📊 Génération de '.count($testCases).' logs de test...');
        $this->newLine();

        foreach ($testCases as $testCase) {
            $log = ActivityLog::create([
                'user_id' => $testCase['user_id'],

                'user_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', $testCase['user_id']),
                'action' => $testCase['action'],
                'description' => $testCase['description'],
                'performed_at' => now(),
            ]);

            $this->displayLogInfo($log);
        }

        $this->newLine();
        $this->info('✅ Test terminé !');
        $this->info('📝 Format du code : ID(2) + USER_ID(2) + AAMMJJHHMMSS(12) = 16 caractères');

        return Command::SUCCESS;
    }

    private function displayLogInfo($log)
    {
        $this->line('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info("📌 Log ID: {$log->id}");
        $this->line("   Code généré: <fg=bright-green>{$log->code}</>");
        $this->line('   Longueur: '.strlen($log->code).' caractères');
        $this->newLine();

        // Décomposer le code
        $idPart = substr($log->code, 0, 2);
        $userIdPart = substr($log->code, 2, 2);
        $datePart = substr($log->code, 4);

        $this->line('   Décomposition:');
        $this->line("   ├─ ID (2 car.):      <fg=cyan>{$idPart}</> → ".intval($idPart));
        $this->line("   ├─ USER_ID (2 car.): <fg=cyan>{$userIdPart}</> → ".($log->user_id ?? 'null'));
        $this->line("   └─ DATE (12 car.):   <fg=cyan>{$datePart}</>");

        // Reformater la date pour l'affichage
        if (strlen($datePart) === 12) {
            $year = '20'.substr($datePart, 0, 2);
            $month = substr($datePart, 2, 2);
            $day = substr($datePart, 4, 2);
            $hour = substr($datePart, 6, 2);
            $minute = substr($datePart, 8, 2);
            $second = substr($datePart, 10, 2);

            $this->line("      → {$day}/{$month}/{$year} à {$hour}:{$minute}:{$second}");
        }

        $this->line("   Action: {$log->action}");
        $this->line("   Description: {$log->description}");
        $this->newLine();
    }
}
