<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SuiviCreance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NettoyerCreancesResiduelles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'creances:nettoyer-residuels 
                            {--tolerance=2.0 : Tolérance en FCFA pour considérer une créance comme soldée (défaut: 2.0)}
                            {--dry-run : Afficher les créances qui seraient nettoyées sans les modifier}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nettoie les créances avec des montants résiduels très faibles dus aux problèmes d\'arrondi';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tolerance = (float) $this->option('tolerance');
        $dryRun = $this->option('dry-run');

        $this->info("🔍 Recherche des créances avec montant restant < {$tolerance} FCFA...");

        // Trouver les créances avec montant restant très faible
        // Inclure toutes les créances avec montant_restant < tolérance, même si statut = 'solde'
        // car certaines peuvent avoir été marquées comme soldées mais avoir encore un montant résiduel
        $creancesResiduelles = SuiviCreance::where('montant_restant', '>', 0)
            ->where('montant_restant', '<', $tolerance)
            ->with('facture', 'client')
            ->get();

        if ($creancesResiduelles->isEmpty()) {
            $this->info("✅ Aucune créance résiduelle trouvée.");
            return 0;
        }

        $this->info("📊 Trouvé {$creancesResiduelles->count()} créance(s) résiduelle(s) :");
        $this->newLine();

        $tableData = [];
        foreach ($creancesResiduelles as $creance) {
            $tableData[] = [
                'ID' => $creance->id,
                'Facture' => $creance->facture ? $creance->facture->code_facture : 'N/A',
                'Client' => $creance->client ? $creance->client->nom : 'N/A',
                'Montant Initial' => number_format($creance->montant_initial, 2, ',', ' ') . ' FCFA',
                'Montant Restant' => number_format($creance->montant_restant, 2, ',', ' ') . ' FCFA',
                'Statut' => $creance->statut_suivi,
            ];
        }

        $this->table(
            ['ID', 'Facture', 'Client', 'Montant Initial', 'Montant Restant', 'Statut'],
            $tableData
        );

        if ($dryRun) {
            $this->warn("⚠️  Mode dry-run activé. Aucune modification n'a été effectuée.");
            $this->info("Pour nettoyer ces créances, exécutez la commande sans --dry-run");
            return 0;
        }

        if (!$this->confirm("Voulez-vous nettoyer ces créances ? (Les montants restants seront mis à 0 et le statut sera 'solde')")) {
            $this->info("❌ Opération annulée.");
            return 0;
        }

        DB::beginTransaction();
        try {
            $nettoyees = 0;
            foreach ($creancesResiduelles as $creance) {
                $montantRestantAvant = $creance->montant_restant;
                
                // Mettre le montant restant à 0
                $creance->montant_restant = 0;
                
                // Mettre le pourcentage payé à 100%
                if ($creance->montant_initial > 0) {
                    $creance->pourcentage_paye = 100.00;
                }
                
                // Mettre à jour le statut
                $creance->statut_suivi = 'solde';
                $creance->save();

                $nettoyees++;

                Log::info('Créance résiduelle nettoyée', [
                    'suivi_creance_id' => $creance->id,
                    'facture_id' => $creance->facture_id,
                    'montant_restant_avant' => $montantRestantAvant,
                    'montant_restant_apres' => 0,
                ]);
            }

            DB::commit();

            $this->info("✅ {$nettoyees} créance(s) nettoyée(s) avec succès !");
            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Erreur lors du nettoyage : " . $e->getMessage());
            Log::error('Erreur lors du nettoyage des créances résiduelles', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
}
