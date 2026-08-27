<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\CreerProformasRecouvrementController;
use Illuminate\Http\Request;

class CreerProformasRecouvrement extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recouvrement:creer-donnees-test 
                            {--force : Forcer la création sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Créer 10 proformas validées en factures avec différents niveaux de recouvrement';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 GÉNÉRATEUR DE DONNÉES DE RECOUVREMENT');
        $this->line('========================================');
        $this->newLine();

        $this->info('Ce script va créer 10 proformas validées en factures avec différents niveaux de recouvrement :');
        $this->newLine();

        $this->line('📊 Répartition des niveaux :');
        $this->line('  🟡 Retard simple (1-29j)  : 2 factures');
        $this->line('  🟠 Relance 1 (30-59j)     : 3 factures');
        $this->line('  🔴 Relance 2 (60-89j)     : 3 factures');
        $this->line('  🟣 Contentieux (90j+)     : 2 factures');
        $this->newLine();

        if (!$this->option('force')) {
            if (!$this->confirm('⚠️  ATTENTION : Ce script va créer des données de test dans la base. Voulez-vous continuer ?')) {
                $this->error('❌ Opération annulée.');
                return 1;
            }
        }

        $this->newLine();
        $this->info('🔄 Lancement de la génération...');
        $this->newLine();

        try {
            $controller = new CreerProformasRecouvrementController();
            $request = new Request();

            $result = $controller->creerProformasRecouvrement($request);

            if ($result->getData()->success) {
                $this->newLine();
                $this->info('✨ Script terminé avec succès !');
                $this->line('🔗 Accédez à votre interface de gestion des créances pour voir les résultats.');
                $this->line('📱 Onglet : "🚨 Recouvrement"');
                $this->newLine();

                $this->table(
                    ['Métrique', 'Valeur'],
                    [
                        ['Factures créées', $result->getData()->factures_creees],
                        ['Suivis de créances', $result->getData()->suivis_creances],
                    ]
                );

                return 0;
            } else {
                $this->error('❌ Erreur : ' . $result->getData()->error);
                return 1;
            }
        } catch (\Exception $e) {
            $this->error('❌ Erreur lors de l\'exécution : ' . $e->getMessage());
            return 1;
        }
    }
}

