<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Caisse;
use App\Models\MouvementCaisse;

class VerifierCohérenceSoldes extends Command
{
    protected $signature = 'caisses:verifier-coherence';
    protected $description = 'Vérifie la cohérence entre les soldes des caisses et les mouvements en base de données';

    public function handle()
    {
        $this->info('🔍 Vérification de la cohérence des soldes des caisses...');
        $this->newLine();

        try {
            $caisses = Caisse::all();
            
            $this->info("📊 {$caisses->count()} caisse(s) à vérifier");
            $this->newLine();

            $incoherences = [];
            $totalDifference = 0;

            foreach ($caisses as $caisse) {
                // Solde stocké en base
                $soldeStocke = (float)$caisse->solde_actuel;
                
                // Solde calculé à partir des mouvements
                $soldeCalcule = (float)$caisse->solde_calcule;
                
                // Différence
                $difference = $soldeCalcule - $soldeStocke;
                
                // Détails des mouvements
                $encaissements = $caisse->mouvements()
                    ->whereIn('type_mouvement', ['encaissement', 'entree'])
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                $decaissements = $caisse->mouvements()
                    ->whereIn('type_mouvement', ['decaissement', 'sortie', 'avance'])
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                $transfertsRecus = MouvementCaisse::where('caisse_destination_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisse->id))
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                $transfertsEmis = $caisse->mouvements()
                    ->where('type_mouvement', 'transfert')
                    ->where('statut', 'valide')
                    ->sum('montant');
                
                $nombreMouvements = $caisse->mouvements()->where('statut', 'valide')->count();
                
                // Afficher les détails pour chaque caisse
                $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
                $this->line("🏦 {$caisse->nom_caisse} (ID: {$caisse->id})");
                $this->line("   Agence: " . ($caisse->agence ? $caisse->agence->libelle : 'N/A'));
                $this->line("   ──────────────────────────────────────────────");
                $this->line("   📊 Solde initial: " . number_format($caisse->solde_initial, 0, ',', ' ') . " FCFA");
                $this->line("   💰 Encaissements validés: +" . number_format($encaissements, 0, ',', ' ') . " FCFA");
                $this->line("   💸 Décaissements validés: -" . number_format($decaissements, 0, ',', ' ') . " FCFA");
                $this->line("   ➡️  Transferts reçus: +" . number_format($transfertsRecus, 0, ',', ' ') . " FCFA");
                $this->line("   ⬅️  Transferts émis: -" . number_format($transfertsEmis, 0, ',', ' ') . " FCFA");
                $this->line("   ──────────────────────────────────────────────");
                $this->line("   📈 Solde calculé (théorique): " . number_format($soldeCalcule, 0, ',', ' ') . " FCFA");
                $this->line("   💾 Solde stocké en base: " . number_format($soldeStocke, 0, ',', ' ') . " FCFA");
                
                if (abs($difference) > 0.01) {
                    $this->error("   ❌ DIFFÉRENCE: " . number_format($difference, 0, ',', ' ') . " FCFA");
                    $incoherences[] = [
                        'caisse' => $caisse->nom_caisse,
                        'id' => $caisse->id,
                        'solde_calcule' => $soldeCalcule,
                        'solde_stocke' => $soldeStocke,
                        'difference' => $difference,
                    ];
                    $totalDifference += abs($difference);
                } else {
                    $this->info("   ✅ Cohérent");
                }
                
                $this->line("   📋 Nombre de mouvements validés: {$nombreMouvements}");
                $this->newLine();
            }

            $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
            $this->newLine();
            
            if (count($incoherences) > 0) {
                $this->error("⚠️  INCOHÉRENCES DÉTECTÉES:");
                $this->line("   • Nombre de caisses avec incohérence: " . count($incoherences));
                $this->line("   • Montant total des différences: " . number_format($totalDifference, 0, ',', ' ') . " FCFA");
                $this->newLine();
                $this->info("💡 Pour corriger, exécutez: php artisan caisses:recalculer-soldes");
                return 1;
            } else {
                $this->info("✅ Toutes les caisses sont cohérentes!");
                return 0;
            }
        } catch (\Exception $e) {
            $this->error("❌ Erreur lors de la vérification: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }
    }
}
