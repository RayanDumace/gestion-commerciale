<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Production;

class InitializeProductionStock extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'production:init-stock';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initialiser le champ stock_actuel avec les valeurs de quantite_conforme pour les productions existantes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Initialisation du stock actuel des productions...');

        $productions = Production::all();
        $count = 0;

        foreach ($productions as $production) {
            // Initialiser stock_actuel avec quantite_conforme si stock_actuel est 0 ou null
            if ($production->stock_actuel == 0 || $production->stock_actuel === null) {
                $production->update([
                    'stock_actuel' => $production->quantite_conforme
                ]);
                $count++;
                $this->line("Production {$production->numero}: stock_actuel initialisé à {$production->quantite_conforme}");
            }
        }

        $this->info("✅ {$count} productions ont été mises à jour.");
        $this->info('Initialisation terminée avec succès !');
    }
}
