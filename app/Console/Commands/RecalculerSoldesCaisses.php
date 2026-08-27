<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Caisse;

class RecalculerSoldesCaisses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'caisses:recalculer-soldes {--caisse-id= : ID d\'une caisse spécifique}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalcule les soldes actuels de toutes les caisses à partir du solde initial et des mouvements validés';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $caisseId = $this->option('caisse-id');

        $this->info('🔄 Recalcul des soldes des caisses...');
        $this->newLine();

        try {
            if ($caisseId) {
                $caisses = Caisse::where('id', $caisseId)->get();
                if ($caisses->isEmpty()) {
                    $this->error("❌ Aucune caisse trouvée avec l'ID: {$caisseId}");
                    return 1;
                }
            } else {
                $caisses = Caisse::all();
            }

            $this->info("📊 {$caisses->count()} caisse(s) à traiter");
            $this->newLine();

            $bar = $this->output->createProgressBar($caisses->count());
            $bar->start();

            $corrigees = 0;
            $totalCorrection = 0;

            foreach ($caisses as $caisse) {
                $ancienSolde = (float)$caisse->solde_actuel;
                $nouveauSolde = $caisse->recalculerSoldeActuel();
                
                $difference = $nouveauSolde - $ancienSolde;
                
                if (abs($difference) > 0.01) { // Tolérance de 0.01 FCFA
                    $corrigees++;
                    $totalCorrection += abs($difference);
                    
                    $this->newLine();
                    $this->line("  🏦 {$caisse->nom_caisse}");
                    $this->line("     Solde initial: " . number_format($caisse->solde_initial, 0, ',', ' ') . " FCFA");
                    $this->line("     Ancien solde actuel: " . number_format($ancienSolde, 0, ',', ' ') . " FCFA");
                    $this->line("     Nouveau solde actuel: " . number_format($nouveauSolde, 0, ',', ' ') . " FCFA");
                    if ($difference > 0) {
                        $this->line("     ⬆️  Correction: +" . number_format($difference, 0, ',', ' ') . " FCFA");
                    } else {
                        $this->line("     ⬇️  Correction: " . number_format($difference, 0, ',', ' ') . " FCFA");
                    }
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            $this->info("✅ Recalcul terminé!");
            $this->line("   • Caisses traitées: {$caisses->count()}");
            $this->line("   • Caisses corrigées: {$corrigees}");
            if ($corrigees > 0) {
                $this->line("   • Montant total corrigé: " . number_format($totalCorrection, 0, ',', ' ') . " FCFA");
            }

            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Erreur lors du recalcul: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }
}
